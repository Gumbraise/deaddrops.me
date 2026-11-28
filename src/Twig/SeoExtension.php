<?php

namespace App\Twig;

use App\Seo\PageMeta;
use App\Seo\Seo;
use Twig\Attribute\AsTwigFunction;

final readonly class SeoExtension
{
    public function __construct(private Seo $seo)
    {
    }

    /**
     * Metadata of pages that don't set their own (the map).
     */
    #[AsTwigFunction('seo_default_meta')]
    public function defaultMeta(): PageMeta
    {
        return $this->seo->home();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[AsTwigFunction('seo_site_graph')]
    public function siteGraph(): array
    {
        return $this->seo->siteGraph();
    }
}
