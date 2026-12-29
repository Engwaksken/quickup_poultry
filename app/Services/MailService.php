<?php

namespace App\Services;

use App\Models\BirdMonthlyImage;
use App\Models\EmailSetting;
use App\Models\Sale;
use App\Models\SalePayment;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

/**
 * Ports the original api/mail-function.php. Deliberately uses PHPMailer directly
 * (rather than Laravel's Mail facade) because SMTP credentials live in the
 * `email_settings` table and are editable at runtime, exactly like the original app.
 */
class MailService
{
    public function getSettings(): EmailSetting
    {
        $settings = EmailSetting::where('is_active', true)->orderByDesc('id')->first();

        if (!$settings) {
            throw new RuntimeException('Email settings not configured.');
        }

        return $settings;
    }

    public function createMailer(): PHPMailer
    {
        $settings = $this->getSettings();

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $settings->smtp_host;
        $mail->Port = (int) $settings->smtp_port;
        $mail->SMTPAuth = true;
        $mail->Username = $settings->smtp_user;
        $mail->Password = $settings->smtp_password;

        if ($settings->smtp_secure === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($settings->smtp_secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }

        $mail->setFrom($settings->from_email, $settings->from_name);
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);

        return $mail;
    }

    /**
     * @param  array<int, array{path: string, name?: string}>  $attachments
     */
    public function sendSystemEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        array $attachments = [],
    ): bool {
        try {
            $mail = $this->createMailer();

            $mail->addAddress($toEmail, $toName);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

            foreach ($attachments as $file) {
                if (!empty($file['path']) && file_exists($file['path'])) {
                    $mail->addAttachment($file['path'], $file['name'] ?? basename($file['path']));
                }
            }

            return $mail->send();
        } catch (Throwable|PHPMailerException $e) {
            report($e);

            return false;
        }
    }

    public function sendInvoiceEmail(Sale $sale, string $invoicePdfPath = ''): bool
    {
        $sale->loadMissing('member', 'branch');

        if (!$sale->member || empty($sale->member->email)) {
            return false;
        }

        $subject = 'Invoice '.($sale->invoice_number ?? '').' - Bird Sale';

        $body = '
            <div style="font-family:Arial,sans-serif;line-height:1.6;color:#111827;">
                <h2>Bird Sale Invoice</h2>
                <p>Hello <strong>'.e($sale->member->name).'</strong>,</p>
                <p>Your sale invoice has been generated successfully.</p>
                <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;width:100%;max-width:600px;">
                    <tr><td><strong>Invoice Number</strong></td><td>'.e($sale->invoice_number ?? '-').'</td></tr>
                    <tr><td><strong>Branch</strong></td><td>'.e($sale->branch->name ?? '-').'</td></tr>
                    <tr><td><strong>Total Amount</strong></td><td>UGX '.number_format((float) $sale->total_amount).'</td></tr>
                    <tr><td><strong>Amount Paid</strong></td><td>UGX '.number_format((float) $sale->amount_paid).'</td></tr>
                    <tr><td><strong>Balance</strong></td><td>UGX '.number_format((float) $sale->balance).'</td></tr>
                    <tr><td><strong>Status</strong></td><td>'.e(strtoupper($sale->payment_status)).'</td></tr>
                </table>
                <p>Please find the invoice attached.</p>
                <p>Thank you.</p>
            </div>
        ';

        $attachments = [];
        if ($invoicePdfPath !== '' && file_exists($invoicePdfPath)) {
            $attachments[] = [
                'path' => $invoicePdfPath,
                'name' => 'Invoice-'.($sale->invoice_number ?? $sale->id).'.pdf',
            ];
        }

        return $this->sendSystemEmail($sale->member->email, $sale->member->name, $subject, $body, '', $attachments);
    }

    public function sendReceiptEmail(SalePayment $payment, string $receiptPdfPath = ''): bool
    {
        $payment->loadMissing('sale.member', 'sale.branch');
        $sale = $payment->sale;

        if (!$sale || !$sale->member || empty($sale->member->email)) {
            return false;
        }

        $subject = 'Receipt '.($payment->receipt_number ?? '').' - Payment Received';

        $body = '
            <div style="font-family:Arial,sans-serif;line-height:1.6;color:#111827;">
                <h2>Payment Receipt</h2>
                <p>Hello <strong>'.e($sale->member->name).'</strong>,</p>
                <p>Your payment has been received successfully.</p>
                <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;width:100%;max-width:600px;">
                    <tr><td><strong>Receipt Number</strong></td><td>'.e($payment->receipt_number ?? '-').'</td></tr>
                    <tr><td><strong>Invoice Number</strong></td><td>'.e($sale->invoice_number ?? '-').'</td></tr>
                    <tr><td><strong>Payment Date</strong></td><td>'.e($payment->payment_date->format('Y-m-d')).'</td></tr>
                    <tr><td><strong>Payment Method</strong></td><td>'.e(strtoupper(str_replace('_', ' ', $payment->payment_method ?? '-'))).'</td></tr>
                    <tr><td><strong>Amount Paid</strong></td><td>UGX '.number_format((float) $payment->amount).'</td></tr>
                    <tr><td><strong>Balance</strong></td><td>UGX '.number_format((float) $sale->balance).'</td></tr>
                </table>
                <p>Please find your receipt attached.</p>
                <p>Thank you.</p>
            </div>
        ';

        $attachments = [];
        if ($receiptPdfPath !== '' && file_exists($receiptPdfPath)) {
            $attachments[] = [
                'path' => $receiptPdfPath,
                'name' => 'Receipt-'.($payment->receipt_number ?? $payment->id).'.pdf',
            ];
        }

        return $this->sendSystemEmail($sale->member->email, $sale->member->name, $subject, $body, '', $attachments);
    }

    public function sendMonthlyBirdImageNotification(BirdMonthlyImage $image): bool
    {
        $image->loadMissing('bird', 'member');

        if (!$image->member || empty($image->member->email)) {
            return false;
        }

        $imageUrl = url('storage/'.$image->image_path);
        $monthLabel = $image->image_month->format('F Y');

        $subject = 'Monthly Bird Progress Update - '.($image->bird->tag_number ?? '');

        $body = '
            <div style="font-family:Arial,sans-serif;line-height:1.6;color:#111827;">
                <h2>Monthly Bird Progress Update</h2>
                <p>Hello <strong>'.e($image->member->name).'</strong>,</p>
                <p>A new monthly progress image has been uploaded for your bird.</p>
                <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;width:100%;max-width:600px;">
                    <tr><td><strong>Bird Tag</strong></td><td>'.e($image->bird->tag_number ?? '-').'</td></tr>
                    <tr><td><strong>Type</strong></td><td>'.e($image->bird->type ?? '-').'</td></tr>
                    <tr><td><strong>Month</strong></td><td>'.e($monthLabel).'</td></tr>
                    <tr><td><strong>Weight</strong></td><td>'.e((string) $image->weight).' kg</td></tr>
                </table>
                <p><a href="'.e($imageUrl).'">View the photo</a></p>
                <p>Thank you.</p>
            </div>
        ';

        return $this->sendSystemEmail($image->member->email, $image->member->name, $subject, $body);
    }
}
