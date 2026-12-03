<?php

namespace App\Services;

use App\Models\Article;
use App\Models\CollectionPage;
use App\Models\Project;
use App\Models\Properties;

/**
 * Everything the public site says about the company, as one plain-text page.
 *
 * It is the page /llms.txt serves to outside language models, and the same
 * page is what the site's own assistants are told to answer from: a visitor
 * chatting on the site and a model reading the site from outside must never
 * be told two different things.
 */
class SiteKnowledge
{
    public function __construct(private HomeFacts $facts) {}

    public function text(): string
    {
        return view('llms', [
            'projects' => Project::ordered()->indexable()->get(),
            'properties' => Properties::indexable()->get(),
            'articles' => Article::indexable()->latest()->get(),
            'collections' => CollectionPage::indexable()->latest()->get(),
            'facts' => $this->facts,
        ])->render();
    }
}
