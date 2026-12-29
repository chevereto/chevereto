<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\Classes;

use RuntimeException;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use function Chevereto\Vars\env;

class EmailApis
{
    private static array $required = [
        'smtp' => ['email_smtp_server', 'email_smtp_server_port', 'email_smtp_server_security'],
        'ahasend' => ['email_ahasend_api_key'],
        'ses' => ['email_ses_access_key', 'email_ses_secret_key'],
        'azure' => ['email_azure_resource_name', 'email_azure_key'],
        'brevo' => ['email_brevo_api_key'],
        'infobip' => ['email_infobip_api_key', 'email_infobip_base_url'],
        'mailersend' => ['email_mailersend_api_key'],
        'mailgun' => ['email_mailgun_api_key', 'email_mailgun_domain'],
        'mailjet' => ['email_mailjet_access_key', 'email_mailjet_secret_key'],
        'mailomat' => ['email_mailomat_api_key'],
        'mailpace' => ['email_mailpace_api_token'],
        'mailtrap' => ['email_mailtrap_api_token'],
        'mandrill' => ['email_mandrill_api_key'],
        'microsoftgraph' => ['email_microsoftgraph_client_id', 'email_microsoftgraph_client_secret', 'email_microsoftgraph_tenant_id'],
        'postal' => ['email_postal_api_key', 'email_postal_base_url'],
        'postmark' => ['email_postmark_api_token'],
        'resend' => ['email_resend_api_key'],
        'scaleway' => ['email_scaleway_project_id', 'email_scaleway_api_key'],
        'sendgrid' => ['email_sendgrid_api_key'],
        'sweego' => ['email_sweego_api_key'],
    ];

    private static array $apis = [
        'smtp' => 'SMTP',
        'mail' => 'PHP mail()',
        'ahasend' => 'AhaSend',
        'ses' => 'Amazon SES',
        'azure' => 'Azure',
        'brevo' => 'Brevo',
        'infobip' => 'Infobip',
        'mailersend' => 'MailerSend',
        'mailgun' => 'Mailgun',
        'mailjet' => 'Mailjet',
        'mailomat' => 'Mailomat',
        'mailpace' => 'MailPace',
        'mailtrap' => 'Mailtrap',
        'mandrill' => 'Mandrill',
        'microsoftgraph' => 'Microsoft Graph',
        'postal' => 'Postal',
        'postmark' => 'Postmark',
        'resend' => 'Resend',
        'scaleway' => 'Scaleway',
        'sendgrid' => 'SendGrid',
        'sweego' => 'Sweego',
        'null' => 'Null (dev)',
    ];

    public static function getEnabled(): array
    {
        $enabledApis = self::$apis;
        if (env()['CHEVERETO_SERVICING'] !== 'server') {
            unset($enabledApis['mail']);
        }
        if (env()['CHEVERETO_CONTEXT'] === 'saas') {
            unset($enabledApis['smtp'], $enabledApis['mail']);
        }
        if ((env()['CHEVERETO_ENVIRONMENT'] ?? '') !== 'dev') {
            unset($enabledApis['null']);
        }

        return $enabledApis;
    }

    public static function getRequiredFields(string $api): array
    {
        return self::$required[$api] ?? [];
    }

    public static function getTransport(string $api, array $settings): TransportInterface
    {
        return Transport::fromDsn(
            self::getDsn($api, $settings),
            client: $api === 'microsoftgraph' ? HttpClient::create() : null
        );
    }

    private static function getDsn(string $api, array $settings): string
    {
        return match ($api) {
            'smtp' => self::getSmtpDsn($settings),
            'ahasend' => 'ahasend+api://' . self::encode($settings, 'email_ahasend_api_key') . '@default',
            'ses' => 'ses+api://' . self::encode($settings, 'email_ses_access_key') . ':' . self::encode($settings, 'email_ses_secret_key') . '@default',
            'azure' => 'azure+api://' . self::encode($settings, 'email_azure_resource_name') . ':' . self::encode($settings, 'email_azure_key') . '@default',
            'brevo' => 'brevo+api://' . self::encode($settings, 'email_brevo_api_key') . '@default',
            'infobip' => 'infobip+api://' . self::encode($settings, 'email_infobip_api_key') . '@' . self::encode($settings, 'email_infobip_base_url', 'default'),
            'mailgun' => 'mailgun+api://' . self::encode($settings, 'email_mailgun_api_key') . ':' . self::encode($settings, 'email_mailgun_domain') . '@default',
            'mailjet' => 'mailjet+api://' . self::encode($settings, 'email_mailjet_access_key') . ':' . self::encode($settings, 'email_mailjet_secret_key') . '@default',
            'mailomat' => 'mailomat+api://' . self::encode($settings, 'email_mailomat_api_key') . '@default',
            'mailpace' => 'mailpace+api://' . self::encode($settings, 'email_mailpace_api_token') . '@default',
            'mailersend' => 'mailersend+api://' . self::encode($settings, 'email_mailersend_api_key') . '@default',
            'mailtrap' => 'mailtrap+api://' . self::encode($settings, 'email_mailtrap_api_token') . '@default',
            'mandrill' => 'mandrill+api://' . self::encode($settings, 'email_mandrill_api_key') . '@default',
            'microsoftgraph' => 'microsoftgraph+api://' . self::encode($settings, 'email_microsoftgraph_client_id') . ':' . self::encode($settings, 'email_microsoftgraph_client_secret') . '@default?tenantId=' . self::encode($settings, 'email_microsoftgraph_tenant_id'),
            'postal' => 'postal+api://' . self::encode($settings, 'email_postal_api_key') . '@' . self::encode($settings, 'email_postal_base_url', 'default'),
            'postmark' => 'postmark+api://' . self::encode($settings, 'email_postmark_api_token') . '@default',
            'resend' => 'resend+api://' . self::encode($settings, 'email_resend_api_key') . '@default',
            'scaleway' => 'scaleway+api://' . self::encode($settings, 'email_scaleway_project_id') . ':' . self::encode($settings, 'email_scaleway_api_key') . '@default',
            'sendgrid' => 'sendgrid+api://' . self::encode($settings, 'email_sendgrid_api_key') . '@default',
            'sweego' => 'sweego+api://' . self::encode($settings, 'email_sweego_api_key') . '@default',
            'null' => (env()['CHEVERETO_ENVIRONMENT'] ?? '') === 'dev'
                ? 'null://null'
                : throw new RuntimeException('Null email API is only available in dev environment', 403),
            default => 'sendmail://default',
        };
    }

    private static function getSmtpDsn(array $settings): string
    {
        $username = self::encode($settings, 'email_smtp_server_username');
        $password = self::encode($settings, 'email_smtp_server_password');
        $host = $settings['email_smtp_server'] ?? 'localhost';
        $port = (int) ($settings['email_smtp_server_port'] ?? 25);
        $security = $settings['email_smtp_server_security'] ?? '';
        $scheme = $security === 'ssl' ? 'smtps' : 'smtp';
        $auth = ($username !== '' || $password !== '') ? "{$username}:{$password}@" : '';
        $query = match ($security) {
            'ssl' => '',
            'tls' => '?encryption=tls',
            default => '?verify_peer=false',
        };

        return "{$scheme}://{$auth}{$host}:{$port}{$query}";
    }

    private static function encode(array $settings, string $key, string $default = ''): string
    {
        return urlencode((string) ($settings[$key] ?? $default));
    }
}
