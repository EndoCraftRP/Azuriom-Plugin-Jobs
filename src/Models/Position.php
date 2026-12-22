<?php

namespace Azuriom\Plugin\Jobs\Models;

use Azuriom\Models\Traits\HasTablePrefix;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Position extends Model
{
    use HasTablePrefix;

    protected $prefix = 'jobs_apply_';

    protected $fillable = ['name', 'slug', 'description', 'icon', 'summary', 'is_open', 'max_pending', 'order', 'show_applications_count', 'published_at', 'closed_at', 'keywords'];

    protected $casts = ['is_open' => 'boolean', 'show_applications_count' => 'boolean', 'published_at' => 'datetime', 'closed_at' => 'datetime', 'keywords' => 'array'];

    public function fields()
    {
        return $this->hasMany(Field::class)->orderBy('order');
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function isAcceptingApplications(): bool
    {
        if (!$this->is_open) {
            return false;
        }
        if ($this->published_at !== null && now()->lt($this->published_at)) {
            return false;
        }
        if ($this->closed_at !== null && now()->gt($this->closed_at)) {
            return false;
        }

        if ($this->max_pending === null) {
            return true;
        }

        return $this->applications()
                ->whereIn('status', ['pending', 'reviewing'])
                ->count() < $this->max_pending;
    }

    public function translatedName(): string
    {
        $key = 'jobs::messages.defaults.' . $this->slug . '.name';
        $value = trans($key);

        return $value === $key ? $this->name : $value;
    }

    public function translatedDescription(): string
    {
        if ($this->description !== null && trim($this->description) !== '') {
            return $this->description;
        }

        $key = 'jobs::messages.defaults.' . $this->slug . '.description';
        $value = trans($key);

        return $value === $key ? '' : $value;
    }

    public function shortSummary(): string
    {
        if (filled($this->summary)) {
            return $this->summary;
        }

        $text = html_entity_decode(strip_tags($this->translatedDescription()), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish($text), 150);
    }

    public function fieldSections(): Collection
    {
        return $this->fields->groupBy(fn (Field $field) => (string) $field->option('section', ''));
    }

    public function descriptionSections(): array
    {
        $html = trim($this->translatedDescription());

        if ($html === '') {
            return [];
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $sections = [['title' => null, 'html' => '']];

        foreach (iterator_to_array($document->getElementsByTagName('body')->item(0)->childNodes) as $node) {
            $title = $this->extractHeading($node);

            if ($title !== null) {
                $sections[] = ['title' => $title, 'html' => ''];
            }

            if ($this->isBlankNode($node)) {
                continue;
            }

            $sections[array_key_last($sections)]['html'] .= $document->saveHTML($node);
        }

        return array_values(array_filter($sections, fn (array $section) => $section['html'] !== ''));
    }

    private function extractHeading(\DOMNode $node): ?string
    {
        if ($node->nodeName !== 'p') {
            return null;
        }

        $heading = [];
        $text = '';

        foreach ($node->childNodes as $child) {
            if ($child->nodeName === 'br') {
                $heading[] = $child;
                break;
            }

            if ($child->nodeType === XML_TEXT_NODE && Str::squish($child->textContent) !== '') {
                return null;
            }

            $heading[] = $child;
            $text .= $child->textContent;
        }

        $text = Str::squish($text);

        if (! Str::endsWith($text, ':') || mb_strlen($text) > 80) {
            return null;
        }

        foreach ($heading as $child) {
            $node->removeChild($child);
        }

        foreach (['role' => 'rôle', 'conditions' => 'conditions', 'next' => 'suite'] as $key => $prefix) {
            if (Str::startsWith(Str::lower($text), $prefix)) {
                return trans('jobs::messages.headings.'.$key);
            }
        }

        return trim(rtrim($text, ':'));
    }

    private function isBlankNode(\DOMNode $node): bool
    {
        if (Str::squish($node->textContent) !== '') {
            return false;
        }

        return ! $node instanceof \DOMElement || $node->getElementsByTagName('*')->length === $node->getElementsByTagName('br')->length;
    }
}
