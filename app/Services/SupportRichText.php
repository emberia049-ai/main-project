<?php

namespace App\Services;

use Illuminate\Support\HtmlString;

class SupportRichText
{
    public function clean(?string $value): string
    {
        $value = $value ?? '';
        if (!class_exists(\HTMLPurifier::class)) { return nl2br(e($value)); }
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,blockquote');
        $config->set('Cache.DefinitionImpl', null);
        // No attributes, links, images, CSS, embeds or external resource requests.
        return (new \HTMLPurifier($config))->purify($value);
    }

    public function render(?string $value): HtmlString
    {
        return new HtmlString($this->clean($value));
    }
}
