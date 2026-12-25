<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests\Unit;

use DashaMail\Laravel\Api\Request;
use DashaMail\Laravel\Api\Response;
use DashaMail\Laravel\DashaMailClient;
use DashaMail\Laravel\Exceptions\ApiException;
use DashaMail\Laravel\Exceptions\ConnectionException;
use DashaMail\Laravel\Exceptions\InvalidResponse;
use Illuminate\Http\Client\ConnectionException as Timeout;
use Illuminate\Http\Client\Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

final class BehaviorTest extends TestCase
{
    private function client(array $steps, int $reads = 0): DashaMailClient
    {
        $factory = new Factory;
        $factory->preventStrayRequests();
        $sequence = $factory->fakeSequence();
        foreach ($steps as $step) {
            $sequence->push(...$step);
        }

        return new DashaMailClient($factory, 'offline', readRetries: $reads);
    }

    private function valid(): array
    {
        return ['to' => 'recipient@example.org', 'from_email' => 'sender@example.org', 'message' => 'HTML'];
    }

    #[DataProvider('badRequests')]
    public function test_invalid_parameters(string $action, array $route, array $values): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Request::make($action, $route, $values);
    }

    public static function badRequests(): iterable
    {
        yield 'unknown route' => ['fake-unsupported', [], []];
        yield 'missing name' => ['create-list', [], []];
        yield 'encoded dot' => ['get-list', ['list_id' => '..'], []];
        yield 'empty path' => ['get-list', ['list_id' => ''], []];
        yield 'unknown field' => ['get-lists', [], ['unused' => 1]];
        yield 'key override' => ['get-lists', [], ['api_key' => 'fake']];
        yield 'merge zero padding' => ['add-member', ['list_id' => 1], ['email' => 'one@example.org', 'merge_01' => 'bad']];
        yield 'presence flag zero' => ['get-lists', [], ['merge_json' => 0]];
        yield 'presence query flag zero' => ['get-campaigns', [], ['ab_variants' => 0]];
        yield 'presence report flag zero' => ['report-summary', ['campaign_id' => 1], ['fast' => 0]];
        yield 'zero-based merge flag zero' => ['add-member', ['list_id' => 1], ['email' => 'one@example.org', 'merge_0' => 0]];
        yield 'switch outside zero-one' => ['optimize-image', [], ['image' => 'eA==', 'resize' => 2]];
        yield 'invalid path scope' => ['get-lists', ['list_id' => 1], []];
        yield 'mismatched transaction' => ['check-message', ['transaction_id' => 'a'], ['transaction_id' => 'b']];
        yield 'mismatched merge id' => ['update-field', ['list_id' => 1, 'merge_id' => 2], ['merge_id' => 7]];
        yield 'no body' => ['send-message', [], ['from_email' => 'from@example.org', 'to' => 'to@example.org']];
        yield 'no sender' => ['send-message', [], ['plain_text' => 'Text', 'to' => 'to@example.org']];
        yield 'array in query' => ['get-lists', [], ['limit' => [35]]];
    }

    public function test_preserve_zero_and_metadata(): void
    {
        $factory = new Factory;
        $factory->fake(function ($request) {
            $this->assertSame('https://api.dashamail.com/v2/lists?limit=1&offset=0', $request->url());

            return Factory::response(['response' => ['data' => [['id' => '001', 'custom' => 'v']]], 'meta' => ['has_more' => true]]);
        });
        $result = (new DashaMailClient($factory, 'test'))->getLists(['limit' => 1, 'offset' => 0]);
        $this->assertTrue($result->meta['has_more']);
        $this->assertSame('v', $result->data[0]['custom']);
    }

    public function test_encoded_custom_field_and_email(): void
    {
        $mail = 'name+news@example.org';
        $id = 'Уведомление /?&%#';
        $request = Request::make('get-member', ['list_id' => 7, 'email' => $mail], []);
        $this->assertSame('/lists/7/members/'.rawurlencode($mail), $request->path);
        $status = Request::make('check-message', ['transaction_id' => $id], []);
        $this->assertSame($id, $status->query['transaction_id']);
        $this->assertNull($status->body);
        $request = Request::make('add-member', ['list_id' => 7], ['email' => $mail, 'merge_23' => 'Иван', 'update' => true]);
        $this->assertSame(1, $request->body['update']);
        $this->assertSame('Иван', $request->body['merge_23']);
    }

    public function test_switches_allow_zero(): void
    {
        $request = Request::make('optimize-image', [], ['image' => 'eA==', 'resize' => 0, 'lossy' => false]);
        $this->assertSame(0, $request->body['resize']);
        $this->assertSame(0, $request->body['lossy']);

        $request = Request::make('update-campaign', ['campaign_id' => 1], ['replyto_add' => 0]);
        $this->assertSame(0, $request->body['replyto_add']);
    }

    public function test_optimize_image_requires_image(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Request::make('optimize-image', [], []);
    }

    public function test_partial_batch_in_successful_envelope(): void
    {
        $client = $this->client([[['response' => ['data' => ['members' => '[{"id":"7","email":"a@example.org"},{"id":8,"email":"b@example.org"}]', 'fake_count' => '1', 'confirmed_count' => '5', 'updated' => 0]]], 201]]);
        $result = $client->addMembersBatch(9, ['batch' => [['email' => 'a@example.org'], ['email' => 'b@example.org'], ['email' => 'invalid']]]);
        $this->assertCount(2, $result->acceptedMembers());
        $this->assertSame(['fake_count' => 1], $result->rejectionCounts());
    }

    public function test_accepted_members_wraps_invalid_json(): void
    {
        $this->expectException(InvalidResponse::class);
        (new Response(['members' => '{bad']))->acceptedMembers();
    }

    public function test_http200_with_error(): void
    {
        $client = $this->client([[['response' => ['msg' => ['err_code' => '62', 'text' => 'forbidden'], 'data' => null]]]]);
        try {
            $client->getBalance();
            self::fail('API error lost');
        } catch (ApiException $error) {
            $this->assertSame(200, $error->status);
            $this->assertSame(62, $error->apiCode);
        }
    }

    public function test_scope_is_typed(): void
    {
        $client = $this->client([[['error' => ['code' => 62, 'message' => 'offline', 'details' => ['required_scope' => 'sites.read']]], 403]]);
        try {
            $client->sitesList();
            self::fail('ignored scope');
        } catch (ApiException $error) {
            self::assertSame('sites.read', $error->requiredScope);
            self::assertStringNotContainsString('offline', $error->getMessage());
        }
    }

    public function test_http_client_does_not_follow_redirects(): void
    {
        $this->expectException(ApiException::class);
        $this->client([[null, 307, ['Location' => 'https://example.org/redir']]])->getBalance();
    }

    public function test_reads_retry_and_writes_never_replay(): void
    {
        $client = $this->client([['unavailable', 503], [['response' => ['data' => ['ok' => true]]]]], 1);
        $this->assertTrue($client->getBalance()->data['ok']);
        $this->expectException(ApiException::class);
        $this->client([['unavailable', 503], [['response' => ['data' => ['transaction_id' => 'duplicate']]]]], 3)->send($this->valid());
    }

    public function test_no_repeat_if_network_lost(): void
    {
        $factory = new Factory;
        $attempts = 0;
        $factory->fake(function () use (&$attempts) {
            $attempts++;
            throw new Timeout('sensitive transport error');
        });
        try {
            (new DashaMailClient($factory, 'key', readRetries: 3))->send($this->valid());
            self::fail('timeout missed');
        } catch (ConnectionException $error) {
            self::assertSame(1, $attempts);
            self::assertStringNotContainsString('sensitive', $error->getMessage());
        }
    }

    public function test_unknown_receipt_does_not_look_accepted(): void
    {
        $this->expectException(InvalidResponse::class);
        $this->client([[['response' => ['data' => []]], 201]])->send($this->valid());
    }

    #[DataProvider('badSuccess')]
    public function test_malformed_envelope(string $value): void
    {
        $this->expectException(InvalidResponse::class);
        $this->client([[$value, 200]])->getBalance();
    }

    public static function badSuccess(): iterable
    {
        foreach ([
            '<html>',
            'null',
            '{}',
            '{"response":{"msg":{"err_code":0}}}',
            '{"response":{"msg":{"err_code":0},"data":null}}',
            '{"response":{"msg":{"err_code":0},"data":false}}',
            '{"response":{"msg":{"err_code":0},"data":{"ok":0}}}',
        ] as $s) {
            yield [$s];
        }
    }

    public function test_deletion_acknowledgement(): void
    {
        $this->assertSame(200, $this->client([[['response' => ['data' => ['deleted_members' => 'empty']]]]])->deleteList(42)->status);
        $this->expectException(InvalidResponse::class);
        $this->client([[['response' => ['data' => ['deleted' => false]]]]])->deleteList(42);
    }

    public function test_batch_submission_keeps_indices_when_one_request_fails(): void
    {
        $client = $this->client([[['response' => ['data' => ['transaction_id' => 'one']]], 201], [['error' => ['code' => 35]], 422], [['response' => ['data' => ['transaction_id' => 'three']]], 201]]);
        $out = $client->sendBatch(['a' => $this->valid(), 'b' => $this->valid(), 'c' => $this->valid()]);
        $this->assertSame('one', $out['a']->transactionId());
        $this->assertInstanceOf(ApiException::class, $out['b']);
        $this->assertSame('three', $out['c']->transactionId());
    }

    public function test_real_api_receipt_shape_and_status(): void
    {
        $client = $this->client([[['response' => ['data' => ['data' => ['status' => 3, 'statusname' => 'Delivered'], 'log' => [['event' => 'sent'], ['event' => 'delivered']]]]]]]);
        $r = $client->checkMessage('qa-receipt');
        $this->assertSame(3, $r->data['data']['status']);
        $this->assertCount(2, $r->data['log']);
    }

    public function test_binary_and_multipart(): void
    {
        $factory = new Factory;
        $factory->fake(function ($r) {
            self::assertStringContainsString('response=binary', $r->url());
            self::assertStringContainsString('multipart/form-data', $r->header('Content-Type')[0]);
            self::assertStringContainsString('name="file"', $r->body());
            self::assertStringContainsString('name="resize"', $r->body());

            return Factory::response('bytes', 200, ['Content-Type' => 'Image/PNG; charset=binary']);
        });
        $res = (new DashaMailClient($factory, 'test'))->optimizeFile('abc', 'demo.png', ['response' => 'binary', 'resize' => 0]);
        $this->assertSame('bytes', $res->data);
        $this->assertSame('image/png', $res->contentType);
    }

    public function test_binary_response_does_not_mask_errors(): void
    {
        $this->expectException(ApiException::class);
        $this->client([[['error' => ['code' => 5]], 422]])->optimizeImage(['image' => 'YQ==', 'response' => 'binary']);
    }

    public function test_csv_responses_are_returned_unchanged(): void
    {
        $factory = new Factory;
        $factory->fake(function ($request) {
            self::assertStringContainsString('format=csv', $request->url());

            return Factory::response("email,name\na@example.org,Alice\n", 200, ['Content-Type' => 'text/csv; charset=UTF-8']);
        });
        $client = new DashaMailClient($factory, 'test');
        foreach ([$client->siteLeads(7, ['format' => 'csv']), $client->siteVisitors(7, ['format' => 'csv'])] as $response) {
            $this->assertSame("email,name\na@example.org,Alice\n", $response->data);
            $this->assertSame('text/csv', $response->contentType);
            $this->assertSame(200, $response->status);
        }
    }

    public function test_import_file_uses_import_multipart_field(): void
    {
        $factory = new Factory;
        $factory->fake(function ($request) {
            $body = $request->body();
            self::assertStringContainsString('multipart/form-data', $request->header('Content-Type')[0]);
            self::assertStringContainsString('name="import-file"', $body);
            self::assertStringContainsString('filename="subscribers.csv"', $body);
            self::assertStringContainsString('name="email"', $body);
            self::assertStringContainsString('a@example.org', $body);

            return Factory::response(['response' => ['data' => ['task_id' => 42]]], 202);
        });
        $result = (new DashaMailClient($factory, 'test'))->importMembersFile(
            9,
            "email\na@example.org\n",
            'subscribers.csv',
            ['email' => 0, 'type' => 'csv', 'merge_1' => 'Name'],
        );
        $this->assertSame(42, $result->data['task_id']);
    }

    public function test_no_plain_credentials_in_dumps(): void
    {
        $client = new DashaMailClient(new Factory, 'sensitive-placeholder');
        ob_start();
        var_dump($client);
        $raw = ob_get_clean();
        self::assertStringNotContainsString('sensitive-placeholder', $raw);
        self::assertStringNotContainsString('sensitive-placeholder', var_export($client, true));
        self::assertStringNotContainsString('sensitive-placeholder', $this->dumpValue($client));
        $this->expectException(\LogicException::class);
        serialize($client);
    }

    private function dumpValue(mixed $value): string
    {
        $dumper = new CliDumper;
        $dumper->setColors(false);

        return $dumper->dump((new VarCloner)->cloneVar($value), true);
    }

    public function test_with_key_keeps_credentials_separate(): void
    {
        $seen = [];
        $factory = new Factory;
        $factory->fake(function ($request) use (&$seen) {
            $seen[] = $request->header('Authorization')[0] ?? null;

            return Factory::response(['response' => ['data' => ['ok' => true]]]);
        });
        $client = new DashaMailClient($factory, 'first-key');
        $client->withKey('second-key')->getBalance();
        $client->getBalance();
        $this->assertSame(['Bearer second-key', 'Bearer first-key'], $seen);
    }

    public function test_missing_key_rejected_before_io(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DashaMailClient(new Factory, ''))->getBalance();
    }
}
