<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\Factory as Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Resend's HTTP API (https://resend.com/docs/api-reference/emails/send-email),
 * using Laravel's HTTP client so no extra SDK is needed and tests can fake it.
 */
class ResendTransport extends AbstractTransport
{
    public const ENDPOINT = 'https://api.resend.com';

    /** Headers Resend builds itself from the JSON fields. */
    protected const RESERVED_HEADERS = ['from', 'to', 'cc', 'bcc', 'reply-to', 'sender', 'subject', 'date', 'message-id',
        'mime-version', 'content-type', 'content-transfer-encoding', 'return-path'];

    public function __construct(protected Http $http, protected string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();
        $addresses = fn (array $list) => array_map(fn (Address $a) => $a->toString(), $list);

        $headers = [];
        foreach ($email->getHeaders()->all() as $header) {
            if (! in_array(strtolower($header->getName()), self::RESERVED_HEADERS, true)) {
                $headers[$header->getName()] = $header->getBodyAsString();
            }
        }

        $payload = array_filter([
            'from' => ($email->getFrom()[0] ?? $envelope->getSender())->toString(),
            'to' => $addresses($email->getTo()),
            'cc' => $addresses($email->getCc()),
            'bcc' => $addresses($email->getBcc()),
            'reply_to' => $addresses($email->getReplyTo()),
            'subject' => (string) $email->getSubject(),
            'html' => $email->getHtmlBody() !== null ? (string) $email->getHtmlBody() : null,
            'text' => $email->getTextBody() !== null ? (string) $email->getTextBody() : null,
            'headers' => $headers,
            'attachments' => $this->attachments($email),
        ], fn ($v) => $v !== null && $v !== []);

        try {
            $response = $this->http->withToken($this->key)->acceptJson()->timeout(15)
                ->post(self::ENDPOINT.'/emails', $payload);
        } catch (\Throwable $e) {
            throw new TransportException('Resend: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new TransportException('Resend: '.($response->json('message') ?: 'HTTP '.$response->status()));
        }

        if ($id = $response->json('id')) {
            $message->setMessageId($id);
            $email->getHeaders()->addTextHeader('X-Resend-Email-ID', $id);
        }
    }

    protected function attachments(Email $email): array
    {
        return array_map(fn ($part) => array_filter([
            'filename' => $part->getFilename() ?? 'attachment',
            'content' => base64_encode($part->getBody()),
            'content_type' => $part->getContentType(),
            'content_id' => $part->hasContentId() ? $part->getContentId() : null,
        ]), $email->getAttachments());
    }

    public function __toString(): string
    {
        return 'resend+api://default';
    }
}
