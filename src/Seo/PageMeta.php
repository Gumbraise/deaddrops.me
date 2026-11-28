<?php

namespace App\Seo;

/**
 * Everything search engines, social networks and AI assistants read about a page.
 */
final readonly class PageMeta
{
    /**
     * @param string                     $title     full title, as shown in the browser tab and in search results
     * @param string                     $canonical absolute URL
     * @param string                     $image     absolute URL of the 1200x630 Open Graph image
     * @param list<array<string, mixed>> $jsonLd    schema.org objects, rendered as JSON-LD
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $image,
        public string $imageAlt,
        public string $type = 'website',
        public bool $indexable = true,
        public array $jsonLd = [],
    ) {
    }

    public function withoutIndexing(): self
    {
        return new self($this->title, $this->description, $this->canonical, $this->image, $this->imageAlt, $this->type, false, $this->jsonLd);
    }
}
