<?php
/**
 * Mail Provider Contract (Provider Layer)
 * Defines how outgoing mail providers deliver messages.
 */
interface MailProviderInterface {
    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): array;

    public function getStatus(): array;

    public function getConfig(): array;

    public function saveConfig(array $settings): bool;
}
