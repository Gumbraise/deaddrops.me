<?php

namespace App\Content;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Editorial content of the site (content/*.md and content/*.yaml), shared by the HTML pages, the schema.org data
 * and llms-full.txt so the wording only lives in one place.
 */
final readonly class ContentRepository
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/content')]
        private string $directory,
    ) {
    }

    public function markdown(string $name): string
    {
        return $this->read($name.'.md');
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function faq(): array
    {
        /** @var list<array{question: string, answer: string}> */
        return Yaml::parse($this->read('faq.yaml'));
    }

    /**
     * @return array{intro: string, guides: list<array{id: string, name: string, description: string, totalTime: string, supplies?: list<string>, tools?: list<string>, steps: list<array{name: string, text: string}>}>}
     */
    public function howTo(): array
    {
        /** @var array{intro: string, guides: list<array{id: string, name: string, description: string, totalTime: string, supplies?: list<string>, tools?: list<string>, steps: list<array{name: string, text: string}>}>} */
        return Yaml::parse($this->read('howto.yaml'));
    }

    private function read(string $file): string
    {
        $path = $this->directory.'/'.basename($file);
        if (!is_file($path)) {
            throw new \InvalidArgumentException(\sprintf('Unknown content "%s".', $file));
        }

        return (string) file_get_contents($path);
    }
}
