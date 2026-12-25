<?php

declare(strict_types=1);

namespace DashaMail\Laravel\Mail;

use InvalidArgumentException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class PayloadFactory
{
    /** Preserve the actual envelope, including BCC, without leaking a BCC header. */
    public function make(Email $email, Envelope $envelope): array
    {
        $from = $email->getFrom();
        if (count($from) !== 1) {
            throw new InvalidArgumentException('DashaMail requires exactly one From address.');
        }
        $payload = ['from_email' => $from[0]->getAddress(), 'subject' => $email->getSubject() ?? ''];
        if ($from[0]->getName() !== '') {
            $payload['from_name'] = $from[0]->getName();
        }
        $allowed = [];
        foreach ($envelope->getRecipients() as $address) {
            $allowed[strtolower($address->getAddress())] = $address;
        }
        $used = [];
        foreach (['to' => $email->getTo(), 'cc' => $email->getCc(), 'bcc' => $email->getBcc()] as $field => $addresses) {
            $out = [];
            foreach ($addresses as $address) {
                $key = strtolower($address->getAddress());
                if (isset($allowed[$key]) && ! isset($used[$key])) {
                    $out[] = $this->address($address);
                    $used[$key] = true;
                }
            }
            if ($out !== []) {
                $payload[$field] = implode(', ', $out);
            }
        }
        if (! isset($payload['to']) && count($allowed) === 1 && $used === []) {
            $payload['to'] = $this->address(reset($allowed));
            $used = $allowed;
        }
        if (empty($payload['to']) || count($used) !== count($allowed)) {
            throw new InvalidArgumentException('A To recipient and matching envelope are required; BCC recipients cannot be promoted.');
        }
        $html = $this->read($email->getHtmlBody());
        $text = $this->read($email->getTextBody());
        if ($html === '' && $text === '') {
            throw new InvalidArgumentException('Set an HTML or text body.');
        }
        if ($html !== '') {
            $payload['message'] = $html;
        }
        if ($text !== '') {
            $payload['plain_text'] = $text;
        }
        $headers = [];
        if ($email->getReplyTo() !== []) {
            $headers['Reply-To'] = implode(', ', array_map($this->address(...), $email->getReplyTo()));
        }
        foreach ($email->getHeaders()->all() as $header) {
            $key = $header->getName();
            $lower = strtolower($key);
            if ($lower === 'message-id') {
                $payload['message_id'] = trim($header->getBodyAsString(), '<>');

                continue;
            }
            if (in_array($lower, ['from', 'to', 'cc', 'bcc', 'return-path', 'subject', 'date', 'sender', 'reply-to', 'mime-version', 'content-type', 'content-disposition', 'content-transfer-encoding', 'dkim-signature', 'received'], true)) {
                continue;
            }
            if (! preg_match('/^[a-zA-Z0-9-]+$/D', $key) || preg_match('/[\r\n]/', $header->getBodyAsString())) {
                throw new InvalidArgumentException('Invalid mail header.');
            }
            if (array_key_exists($key, $headers)) {
                throw new InvalidArgumentException("The API cannot preserve duplicate header {$key}.");
            }
            $headers[$key] = $header->getBodyAsString();
        }
        if ($headers !== []) {
            $payload['headers'] = $headers;
        }
        $this->attachments($email, $payload);

        return $payload;
    }

    private function address(Address $address): string
    {
        $name = $address->getName();
        if ($name === '') {
            return $address->getAddress();
        }
        if (strpbrk($name, "\r\n") !== false) {
            throw new InvalidArgumentException('Invalid display name.');
        }
        if (strpbrk($name, ',;"<>') !== false) {
            $name = '"'.addcslashes($name, '"'.chr(92)).'"';
        }

        return $name.' <'.$address->getAddress().'>';
    }

    private function read(mixed $value): string
    {
        if ($value === null || is_string($value)) {
            return (string) $value;
        }
        if (is_resource($value)) {
            $meta = stream_get_meta_data($value);
            $pos = $meta['seekable'] ? ftell($value) : false;
            if ($pos !== false) {
                rewind($value);
            }
            try {
                $result = stream_get_contents($value);
                if ($result !== false) {
                    return $result;
                }
            } finally {
                if ($pos !== false) {
                    fseek($value, $pos);
                }
            }
        }
        throw new InvalidArgumentException('Unsupported email body stream.');
    }

    private function attachments(Email $email, array &$payload): void
    {
        $total = 0;
        $used = [];
        foreach ($email->getAttachments() as $part) {
            $filename = $part->getFilename() ?? $part->getName() ?? 'attachment.bin';
            if ($filename === '' || preg_match('~[\r\n\x00/\\\\]|\.(?:php|exe)[. ]*$~i', $filename)) {
                throw new InvalidArgumentException('Invalid or prohibited attachment filename.');
            }
            $body = $part->getBody();
            $total += strlen($body);
            if ($total > 5 * 1024 * 1024) {
                throw new InvalidArgumentException('Combined decoded attachments exceed 5 MiB.');
            }
            if ($part->getDisposition() === 'inline') {
                $type = strtolower($part->getMediaType().'/'.$part->getMediaSubtype());
                if (! in_array($type, ['image/jpeg', 'image/png', 'image/gif'], true)) {
                    throw new InvalidArgumentException('Inline images must be PNG, GIF or JPEG.');
                }
                $cid = $part->hasContentId() ? $part->getContentId() : $filename;
                if (isset($used[$cid])) {
                    throw new InvalidArgumentException('Duplicate inline Content-ID.');
                }
                $used[$cid] = true;
                $payload['inline'][] = ['cid' => $cid, 'mime_type' => $type, 'filename' => $filename, 'body' => base64_encode($body)];
            } else {
                $payload['attachments'][] = ['name' => $filename, 'filebody' => base64_encode($body)];
            }
        }
    }
}
