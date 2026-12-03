<?php

namespace App\Enums;

/**
 * What an incoming request is about, as the triage assistant reads it.
 */
enum RequestCategory: string
{
    case Buyer = 'buyer';
    case Marketer = 'marketer';
    case Partnership = 'partnership';
    case Inquiry = 'inquiry';
    case Complaint = 'complaint';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'مشترٍ محتمل',
            self::Marketer => 'مسوّق عقاري',
            self::Partnership => 'فرصة شراكة',
            self::Inquiry => 'استفسار عام',
            self::Complaint => 'شكوى أو ملاحظة',
            self::Spam => 'غير جاد / مزعج',
        };
    }
}
