<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Models\Setting;
use App\Support\Validator;
use PDO;

final class ContactController
{
    private const ALLOWED_REASONS = [
        'Strategic Business Development',
        'Commercial Excellence',
        'Technology Transformation',
        'Cybersecurity & Identity',
        'Partnership',
        'تطوير الأعمال الاستراتيجي',
        'التميز التجاري',
        'التحول التقني',
        'الأمن السيبراني والهوية',
        'شراكة',
    ];

    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function submit(string $locale): void
    {
        $redirectTo = Url::page('contact', $locale);

        if (!Csrf::verify(Request::input('csrf_token'))) {
            $_SESSION['_flash'] = $locale === 'ar'
                ? 'انتهت صلاحية الجلسة. حاول مرة أخرى.'
                : 'Your session expired. Please try again.';
            Response::redirect($redirectTo);
        }

        $name = (string) Request::input('name', '');
        $email = (string) Request::input('email', '');
        $reason = (string) Request::input('reason', '');
        $message = (string) Request::input('message', '');

        $isValid = Validator::required($name) && Validator::maxLength($name, 200)
            && Validator::email($email)
            && Validator::required($message) && Validator::maxLength($message, 5000)
            && ($reason === '' || Validator::inList($reason, self::ALLOWED_REASONS));

        if (!$isValid) {
            $_SESSION['_flash'] = $locale === 'ar'
                ? 'يرجى إدخال اسمك وبريد إلكتروني صحيح ورسالة.'
                : 'Please provide your name, a valid email and a message.';
            Response::redirect($redirectTo);
        }

        $contact = (new Setting($this->pdo))->get('contact_details', 'all', []);
        $to = is_array($contact) ? ($contact['email'] ?? null) : null;

        if (!$to) {
            $_SESSION['_flash'] = $locale === 'ar'
                ? 'تعذر إرسال الرسالة حاليًا. حاول لاحقًا.'
                : 'This form is not configured yet — please try again later.';
            Response::redirect($redirectTo);
        }

        $host = parse_url((string) $this->config['app_url'], PHP_URL_HOST) ?: 'devisit.de';
        $subject = 'New contact form submission' . ($reason !== '' ? ' — ' . $reason : '');
        $body = "Name: {$name}\nEmail: {$email}\nReason: {$reason}\n\nMessage:\n{$message}\n";
        $headers = implode("\r\n", [
            'From: DeVisIT Website <website@' . $host . '>',
            'Reply-To: ' . $email,
            'Content-Type: text/plain; charset=UTF-8',
            'MIME-Version: 1.0',
        ]);

        $sent = mail($to, $subject, $body, $headers);

        Csrf::rotate();

        $_SESSION['_flash'] = $sent
            ? ($locale === 'ar' ? 'شكرًا لك! تم إرسال رسالتك بنجاح.' : 'Thank you! Your message has been sent.')
            : ($locale === 'ar' ? 'حدث خطأ أثناء الإرسال، حاول لاحقًا.' : 'Something went wrong sending your message. Please try again later.');

        Response::redirect($redirectTo);
    }
}
