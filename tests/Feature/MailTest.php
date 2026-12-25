<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Tests\Feature;

use DashaMail\Laravel\Api\Response;
use DashaMail\Laravel\Contracts\Client;
use DashaMail\Laravel\DashaMailClient;
use DashaMail\Laravel\Exceptions\ApiException;
use DashaMail\Laravel\Exceptions\InvalidResponse;
use DashaMail\Laravel\Facades\DashaMail;
use DashaMail\Laravel\Mail\DashaMailTransport;
use DashaMail\Laravel\Tests\TestCase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

final class ExampleEmail extends Mailable
{
    public function build(): self
    {
        return $this->subject('Receipt')->html('<h1>Заказ</h1>');
    }
}

final class MailTest extends TestCase
{
    public function test_facade_and_dependency_injection(): void
    {
        $this->assertSame(app(Client::class), app(DashaMailClient::class));
        $this->assertSame(app(Client::class), DashaMail::getFacadeRoot());
        $this->assertInstanceOf(DashaMailTransport::class, Mail::mailer()->getSymfonyTransport());
        $this->assertStringNotContainsString('offline-test', (string) Mail::mailer()->getSymfonyTransport());
    }

    public function test_laravel_mailer_with_real_http_adapter_and_fake_server(): void
    {
        Http::fake(['api.dashamail.com/*' => Http::response(['response' => ['data' => ['transaction_id' => 'tx-15']]], 201)]);
        $message = Mail::raw('Тест', function ($mail) {
            $mail->to('user@example.org')->subject('Заказ');
        });
        $this->assertSame('tx-15', $message->getMessageId());
        Http::assertSent(static fn ($r) => $r->method() === 'POST' && $r->url() === 'https://api.dashamail.com/v2/transactional/messages'
            && $r->hasHeader('Authorization', 'Bearer offline-test') && json_decode($r->body(), true)['plain_text'] === 'Тест');
        Http::assertSentCount(1);
    }

    public function test_warm_mailer_and_mailable(): void
    {
        $receipts = [];
        Event::listen(MessageSent::class, static function (MessageSent $event) use (&$receipts): void {
            $receipts[] = $event->sent->getMessageId();
        });
        $transport = Mail::mailer()->getSymfonyTransport();
        $fake = DashaMail::fake();
        $this->assertSame($fake, app(Client::class));
        $this->assertSame($fake, $transport->client());
        Mail::to('reader@example.org')->send(new ExampleEmail);
        $fake->assertSentTo('reader@example.org');
        $fake->assertSentCount(1);
        $fake->assertSent(fn ($mail) => str_contains($mail['message'], 'Заказ'));
        $this->assertSame(['fake-1'], $receipts);
        Http::assertNothingSent();
    }

    public function test_multipart_recipient_visibility(): void
    {
        $fake = DashaMail::fake();
        $p = (new DataPart('logo', 'logo.png', 'image/png'))->asInline()->setContentId('logo@example.org');
        $email = (new Email)->from(new Address('sender@example.org', 'Сервис'))->to('one@example.org')
            ->cc('copy@example.org')->bcc('hidden@example.org')->replyTo('support@example.org')
            ->subject('Чек')->text('plain')->html('<img src="cid:logo@example.org">')
            ->attach('pdf', 'чек.pdf', 'application/pdf')->addPart($p);
        $email->getHeaders()->addTextHeader('X-Project', 'demo');
        $email->getHeaders()->addIdHeader('Message-ID', 'custom@example.org');
        $receipt = Mail::mailer()->getSymfonyTransport()->send($email);
        $body = $fake->sent()[0];
        $this->assertSame('fake-1', $receipt->getMessageId());
        $this->assertSame('one@example.org', $body['to']);
        $this->assertSame('copy@example.org', $body['cc']);
        $this->assertSame('hidden@example.org', $body['bcc']);
        $this->assertSame('sender@example.org', $body['from_email']);
        $this->assertSame('Сервис', $body['from_name']);
        $this->assertSame('plain', $body['plain_text']);
        $this->assertSame('support@example.org', $body['headers']['Reply-To']);
        $this->assertSame('custom@example.org', $body['message_id']);
        $this->assertSame('demo', $body['headers']['X-Project']);
        $this->assertSame('pdf', base64_decode($body['attachments'][0]['filebody'], true));
        $this->assertSame('logo@example.org', $body['inline'][0]['cid']);
        $this->assertSame('logo', base64_decode($body['inline'][0]['body'], true));
        $this->assertArrayNotHasKey('Bcc', $body['headers']);
        $this->assertStringNotContainsString('hidden@example.org', $receipt->getDebug());
    }

    public function test_alternate_recipient_envelope(): void
    {
        $fake = DashaMail::fake();
        $email = (new Email)->from('sender@example.org')->to('original@example.org')->text('body');
        $envelope = new Envelope(new Address('sender@example.org'), [new Address('override@example.org')]);
        Mail::mailer()->getSymfonyTransport()->send($email, $envelope);
        $fake->assertSentTo('override@example.org');
        $fake->assertNotSent(fn ($p) => str_contains($p['to'], 'original'));
    }

    public function test_api_error_has_typed_previous(): void
    {
        $fake = DashaMail::fake();
        $fake->failNextWith(new ApiException(422, 30));
        try {
            Mail::raw('test', fn ($m) => $m->to('test@example.org'));
            $this->fail('expected an error');
        } catch (TransportExceptionInterface $error) {
            $this->assertSame(30, $error->getPrevious()->apiCode);
        }
        $fake->assertSentCount(1);
    }

    public function test_template_is_escaped(): void
    {
        $fake = DashaMail::fake();
        $fake->respond('get-template', new Response([['id' => 72, 'html' => '<p>{{name}}</p>']]));
        DashaMail::sendWithTemplate(72, ['name' => '<img>'], ['to' => 'reader@example.org', 'from_email' => 'sender@example.org']);
        $fake->assertSent(fn ($p) => $p['message'] === '<p>&lt;img&gt;</p>');
        Http::assertNothingSent();
    }

    public function test_fake_send_requires_transaction_id(): void
    {
        $fake = DashaMail::fake();
        $fake->respond('send-message', new Response([]));

        $this->expectException(InvalidResponse::class);
        $fake->send([
            'to' => 'reader@example.org',
            'from_email' => 'sender@example.org',
            'message' => 'HTML',
        ]);
    }

    public function test_transport_dump_does_not_expose_mailer_credentials(): void
    {
        config(['mail.mailers.secondary' => ['transport' => 'dashamail', 'key' => 'mailer-secret-canary']]);
        $dumper = new CliDumper;
        $dumper->setColors(false);
        $defaultDump = $dumper->dump((new VarCloner)->cloneVar(Mail::mailer()->getSymfonyTransport()), true);
        $dumped = $dumper->dump((new VarCloner)->cloneVar(Mail::mailer('secondary')->getSymfonyTransport()), true);

        self::assertStringNotContainsString('offline-test', $defaultDump);
        self::assertStringNotContainsString('mailer-secret-canary', $dumped);
    }
}
