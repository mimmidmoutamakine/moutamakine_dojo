<?php

namespace App\Helpers;

use App\Models\Student;
use App\Models\Payment;
use App\Models\Lead;
use App\Models\GroupSession;

class WhatsApp
{
    /**
     * Build a WhatsApp click-to-chat URL with pre-filled message.
     */
    public static function url(string $phone, string $message): string
    {
        $phone = self::normalizePhone($phone);
        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    /**
     * Normalize Moroccan phone numbers to international format.
     * 0612345678 → 212612345678
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]+/', '', $phone);
        if (str_starts_with($phone, '+')) {
            return ltrim($phone, '+');
        }
        if (str_starts_with($phone, '0')) {
            return '212'.substr($phone, 1);
        }
        return $phone;
    }

    // ────────────────────────────────────────────────────────────
    // PAYMENT MESSAGES
    // ────────────────────────────────────────────────────────────

    /** Payment due in 3 days — friendly reminder (green) */
    public static function paymentDueSoon(Student $student, Payment $payment): string
    {
        $group   = $student->group?->code ?? '';
        $amount  = number_format($payment->amount_remaining, 0).' Dh';
        $date    = $payment->due_date->format('d/m/Y');
        $message = "Bonjour {$student->full_name} 😊\n\n";
        $message .= "Nous vous rappelons amicalement que votre paiement de *{$amount}* ";
        $message .= "pour le groupe *{$group}* est prévu le *{$date}*.\n\n";
        $message .= "Merci de votre confiance 🙏\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /** Payment overdue (yellow — just passed) */
    public static function paymentOverdue(Student $student, Payment $payment): string
    {
        $group  = $student->group?->code ?? '';
        $amount = number_format($payment->amount_remaining, 0).' Dh';
        $date   = $payment->due_date->format('d/m/Y');

        $message = "Bonjour {$student->full_name},\n\n";
        $message .= "Nous avons remarqué que votre paiement de *{$amount}* ";
        $message .= "pour le groupe *{$group}* (dû le {$date}) n'a pas encore été effectué.\n\n";
        $message .= "Merci de régulariser votre situation dès que possible.\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /** Payment overdue by more than 3 days (red — urgent) */
    public static function paymentOverdueCritical(Student $student, Payment $payment): string
    {
        $group   = $student->group?->code ?? '';
        $amount  = number_format($payment->amount_remaining, 0).' Dh';
        $days    = $payment->days_overdue;

        $message = "Bonjour {$student->full_name},\n\n";
        $message .= "⚠️ Votre paiement de *{$amount}* pour le groupe *{$group}* ";
        $message .= "est en retard de *{$days} jours*.\n\n";
        $message .= "Veuillez nous contacter ou effectuer le paiement immédiatement pour ";
        $message .= "maintenir votre inscription active.\n\n";
        $message .= "Merci de votre compréhension.\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /**
     * Get the correct payment reminder URL based on urgency.
     * urgency: soon | warning | danger
     */
    public static function paymentReminderUrl(Student $student, Payment $payment): array
    {
        $phone   = $student->whatsapp_number;
        $urgency = $payment->whatsapp_urgency;

        $message = match($urgency) {
            'soon'    => self::paymentDueSoon($student, $payment),
            'warning' => self::paymentOverdue($student, $payment),
            'danger'  => self::paymentOverdueCritical($student, $payment),
            default   => self::paymentDueSoon($student, $payment),
        };

        return [
            'url'     => self::url($phone, $message),
            'urgency' => $urgency,
            'css'     => match($urgency) {
                'soon'    => 'btn-whatsapp',
                'warning' => 'btn-whatsapp-warn',
                'danger'  => 'btn-whatsapp-danger',
                default   => 'btn-whatsapp',
            },
        ];
    }

    // ────────────────────────────────────────────────────────────
    // LEAD MESSAGES
    // ────────────────────────────────────────────────────────────

    /** General lead follow-up */
    public static function leadFollowup(Lead $lead, string $groupCode = ''): string
    {
        $group   = $groupCode ?: ($lead->language_interest ?? '');
        $message = "Bonjour {$lead->full_name} 👋\n\n";
        $message .= "Nous vous contactons de la part de *Moutamakine Language Center* ";
        $message .= "concernant votre intérêt pour nos cours";
        if ($group) $message .= " de *{$group}*";
        $message .= ".\n\n";
        $message .= "Avez-vous des questions? Nous sommes à votre disposition! 😊\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /** Intro session invitation */
    public static function introSessionReminder(Lead $lead, string $groupCode, string $date, string $time): string
    {
        $message = "Bonjour {$lead->full_name} 😊\n\n";
        $message .= "🎉 Vous êtes invité(e) à notre *séance d'introduction* pour le groupe *{$groupCode}*!\n\n";
        $message .= "📅 Date: *{$date}*\n";
        $message .= "⏰ Heure: *{$time}*\n";
        $message .= "📍 Lieu: Moutamakine Language Center\n\n";
        $message .= "C'est gratuit et sans engagement. Venez découvrir notre méthode! 🌟\n\n";
        $message .= "Confirmez-vous votre présence?\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /** Purchase reminder */
    public static function purchaseReminder(Student $student, float $amount): string
    {
        $amountFmt = number_format($amount, 0).' Dh';
        $message = "Bonjour {$student->full_name},\n\n";
        $message .= "Nous vous rappelons qu'un montant de *{$amountFmt}* ";
        $message .= "est dû pour vos achats au centre.\n\n";
        $message .= "Merci de régulariser lors de votre prochaine visite.\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    public static function leadFollowupUrl(Lead $lead, string $groupCode = ''): string
    {
        return self::url($lead->whatsapp_number, self::leadFollowup($lead, $groupCode));
    }

    public static function introReminderUrl(Lead $lead, string $groupCode, string $date, string $time): string
    {
        return self::url($lead->whatsapp_number, self::introSessionReminder($lead, $groupCode, $date, $time));
    }

    // ────────────────────────────────────────────────────────────
    // ATTENDANCE MESSAGES
    // ────────────────────────────────────────────────────────────

    /** Absence notification — for a specific missed session */
    public static function absenceNotification(Student $student, GroupSession $session): string
    {
        $group   = $student->group?->code ?? '';
        $date    = $session->scheduled_at->format('d/m/Y');
        $time    = $session->scheduled_at->format('H:i');

        $message  = "Bonjour {$student->full_name} 👋\n\n";
        $message .= "Nous avons noté votre absence lors de la séance du groupe *{$group}* ";
        $message .= "du *{$date}* à *{$time}*.\n\n";
        $message .= "Si vous souhaitez rattraper ce cours ou obtenir les notes de la séance, ";
        $message .= "n'hésitez pas à nous contacter.\n\n";
        $message .= "À bientôt! 😊\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    /** At-risk student — missed multiple sessions */
    public static function absenceAtRisk(Student $student, int $missedCount): string
    {
        $group   = $student->group?->code ?? '';

        $message  = "Bonjour {$student->full_name},\n\n";
        $message .= "Nous tenons à vous informer que vous avez manqué *{$missedCount} séances* ";
        $message .= "dans le groupe *{$group}* ces dernières semaines.\n\n";
        $message .= "Une présence régulière est essentielle pour progresser et atteindre vos objectifs. 💪\n\n";
        $message .= "Souhaitez-vous qu'on organise une séance de rattrapage ou de soutien? ";
        $message .= "Nous sommes là pour vous accompagner! 🤝\n\n";
        $message .= "_Moutamakine Language Center_";
        return $message;
    }

    public static function absenceNotificationUrl(Student $student, GroupSession $session): string
    {
        return self::url($student->whatsapp_number, self::absenceNotification($student, $session));
    }

    public static function absenceAtRiskUrl(Student $student, int $missedCount): string
    {
        return self::url($student->whatsapp_number, self::absenceAtRisk($student, $missedCount));
    }

    /** Open WhatsApp with no pre-filled message */
    public static function contactUrl(string $phone): string
    {
        return 'https://wa.me/'.self::normalizePhone($phone);
    }
}
