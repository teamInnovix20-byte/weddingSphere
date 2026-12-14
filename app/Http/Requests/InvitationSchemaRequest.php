<?php

namespace App\Http\Requests;

use App\Invitations\BlockRegistry;
use App\Invitations\PresetRegistry;
use App\Models\InvitationAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InvitationSchemaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fonts = array_keys(config('invitation.fonts', []));
        $scriptFonts = array_keys(array_filter(
            config('invitation.fonts', []),
            fn (array $font) => (bool) ($font['script'] ?? false)
        ));

        $rules = [
            'preset_key' => ['nullable', 'string', Rule::in(array_keys(PresetRegistry::all()))],

            'schema' => ['required', 'array'],
            'schema.theme' => ['required', 'array'],
            'schema.theme.palette' => ['required', 'array'],
            'schema.theme.palette.accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'schema.theme.palette.ink' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'schema.theme.palette.background' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'schema.theme.palette.soft' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'schema.theme.palette.metallic' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'schema.theme.font' => ['required', 'array'],
            'schema.theme.font.display' => ['required', Rule::in($fonts)],
            'schema.theme.font.body' => ['required', Rule::in($fonts)],
            'schema.theme.font.script' => ['nullable', Rule::in($scriptFonts)],
            'schema.theme.font.secondary' => ['nullable', Rule::in($fonts)],
            'schema.theme.languages' => ['required', 'array'],
            'schema.theme.languages.primary' => ['required', Rule::in(array_keys(config('invitation.languages', [])))],
            'schema.theme.languages.secondary' => ['required', Rule::in(array_merge(['none'], array_keys(config('invitation.languages', []))))],
            'schema.theme.motif' => ['required', Rule::in(array_keys(config('invitation.motifs', [])))],
            'schema.theme.motif_opacity' => ['required', 'numeric', 'min:0', 'max:0.3'],
            'schema.theme.envelope' => ['required', 'array'],
            'schema.theme.envelope.enabled' => ['required', 'boolean'],
            'schema.theme.envelope.seal' => ['required', Rule::in(['gold', 'wax', 'ivory'])],
            'schema.theme.envelope.liner' => ['required', Rule::in(['botanical', 'plain', 'none'])],

            'schema.blocks' => ['required', 'array', 'min:1', 'max:'.(int) config('invitation.limits.max_blocks', 40)],
            'schema.blocks.*.id' => ['required', 'string', 'max:40'],
            'schema.blocks.*.type' => ['required', 'string', Rule::in(BlockRegistry::keys())],
            'schema.blocks.*.visible' => ['required', 'boolean'],
            'schema.blocks.*.settings' => ['required', 'array'],
            'schema.blocks.*.settings.width' => ['required', Rule::in(['contained', 'full'])],
            'schema.blocks.*.settings.background' => ['required', Rule::in(['none', 'soft', 'theme'])],
            'schema.blocks.*.settings.padding' => ['required', Rule::in(['none', 'sm', 'md', 'lg'])],
            'schema.blocks.*.settings.align' => ['required', Rule::in(['left', 'center', 'right'])],
            'schema.blocks.*.props' => ['required', 'array'],

            'schema.rsvp' => ['required', 'array'],
            'schema.rsvp.deadline' => ['nullable', 'date_format:Y-m-d'],
            'schema.rsvp.allow_decline' => ['required', 'boolean'],
            'schema.rsvp.show_dietary' => ['required', 'boolean'],
            'schema.rsvp.show_accessibility' => ['required', 'boolean'],
            'schema.rsvp.show_wishes' => ['required', 'boolean'],
        ];

        foreach ($this->input('schema.blocks', []) as $index => $block) {
            $type = is_array($block) ? ($block['type'] ?? null) : null;

            if (! is_string($type) || ! BlockRegistry::exists($type)) {
                continue;
            }

            $rules = array_merge(
                $rules,
                BlockRegistry::rules($type, 'schema.blocks.'.$index.'.props')
            );
        }

        return $rules;
    }

    /**
     * Additional cross-field checks.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $blocks = $this->input('schema.blocks', []);
                $rsvp = 0;

                foreach (is_array($blocks) ? $blocks : [] as $block) {
                    if (is_array($block) && ($block['type'] ?? null) === 'rsvp') {
                        $rsvp++;
                    }
                }

                if ($rsvp !== 1) {
                    $validator->errors()->add('schema.blocks', 'The invitation must include exactly one RSVP block.');
                }

                $wedding = $this->user()?->weddings()->latest('wedding_date')->first();

                if (! $wedding) {
                    return;
                }

                $assetIds = [];

                foreach (is_array($blocks) ? $blocks : [] as $block) {
                    foreach (is_array($block['props'] ?? null) ? $block['props'] : [] as $key => $value) {
                        if (str_ends_with((string) $key, 'asset_id') && $value !== null && $value !== '') {
                            $assetIds[] = (int) $value;
                        }
                    }
                }

                $owned = InvitationAsset::query()
                    ->where('wedding_id', $wedding->id)
                    ->whereIn('id', array_unique($assetIds))
                    ->count();

                if ($assetIds !== [] && $owned !== count(array_unique($assetIds))) {
                    $validator->errors()->add('schema.blocks', 'One or more selected images do not belong to this wedding.');
                }
            },
        ];
    }
}
