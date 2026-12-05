<?php

namespace App\Modules\Website\Actions;

use App\Modules\Website\Models\WebsiteSection;
use Illuminate\Support\Facades\DB;

class UpdateWebsiteSection
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(WebsiteSection $section, array $validated): WebsiteSection
    {
        return DB::transaction(function () use ($section, $validated): WebsiteSection {
            if (array_key_exists('heading', $validated)) {
                $section->heading = $validated['heading'];
            }

            if (array_key_exists('subheading', $validated)) {
                $section->subheading = $validated['subheading'];
            }

            if (array_key_exists('body_content', $validated)) {
                $section->body_content = $validated['body_content'];
            }

            if (array_key_exists('is_visible', $validated)) {
                $section->is_visible = (bool) $validated['is_visible'];
            }

            if (array_key_exists('display_order', $validated)) {
                $section->display_order = (int) $validated['display_order'];
            }

            $section->generation_status = WebsiteSection::GEN_STATUS_MANUALLY_EDITED;
            $section->is_manually_edited = true;
            $section->save();

            return $section->fresh();
        });
    }
}
