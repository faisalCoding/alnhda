<?php

namespace App\Enums;

/**
 * What the panel's writing assistant can draft. Each kind fills a different
 * form, so each comes back in its own shape.
 */
enum DraftKind: string
{
    case Article = 'article';
    case FaqAnswer = 'faq_answer';
    case Seo = 'seo';
}
