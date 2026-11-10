<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BlazeRenderingTest extends TestCase
{
    public function test_folded_buttons_preserve_dynamic_attributes_and_escape_slot_content(): void
    {
        foreach (['primary-button', 'secondary-button', 'danger-button'] as $component) {
            $template = '<x-'.$component.' :id="$id" :disabled="$disabled" class="extra">{{ $label }}</x-'.$component.'>';

            $first = Blade::render($template, ['id' => 'first', 'disabled' => true, 'label' => '<script>first</script>']);
            $second = Blade::render($template, ['id' => 'second', 'disabled' => false, 'label' => '報名行程']);

            $this->assertStringContainsString('id="first"', $first);
            $this->assertStringContainsString('disabled', $first);
            $this->assertStringContainsString('&lt;script&gt;first&lt;/script&gt;', $first);
            $this->assertStringContainsString('extra', $first);
            $this->assertStringContainsString('id="second"', $second);
            $this->assertStringContainsString('報名行程', $second);
            $this->assertStringNotContainsString('disabled', $second);
            $this->assertStringNotContainsString('first', $second);
        }
    }

    public function test_input_disabled_state_and_value_change_between_renders(): void
    {
        $template = '<x-text-input :disabled="$disabled" :value="$value" wire:model="name" />';

        $first = Blade::render($template, ['disabled' => true, 'value' => 'Alice']);
        $second = Blade::render($template, ['disabled' => false, 'value' => 'Bob']);

        $this->assertStringContainsString('disabled', $first);
        $this->assertStringContainsString('value="Alice"', $first);
        $this->assertStringNotContainsString('disabled', $second);
        $this->assertStringContainsString('value="Bob"', $second);
        $this->assertStringContainsString('wire:model="name"', $second);
    }

    public function test_label_falls_back_to_slot_when_dynamic_value_is_null(): void
    {
        $template = '<x-input-label :value="$value" :for="$id">{{ $fallback }}</x-input-label>';

        $first = Blade::render($template, ['value' => '姓名', 'id' => 'first', 'fallback' => '備用']);
        $second = Blade::render($template, ['value' => null, 'id' => 'second', 'fallback' => '<備用>']);

        $this->assertStringContainsString('姓名', $first);
        $this->assertStringNotContainsString('備用', $first);
        $this->assertStringContainsString('for="second"', $second);
        $this->assertStringContainsString('&lt;備用&gt;', $second);
        $this->assertStringNotContainsString('姓名', $second);
    }

    public function test_folded_logo_preserves_dynamic_attributes(): void
    {
        $template = '<x-application-logo :class="$classes" />';

        $this->assertStringContainsString('class="h-11"', Blade::render($template, ['classes' => 'h-11']));
        $this->assertStringContainsString('class="h-6"', Blade::render($template, ['classes' => 'h-6']));
    }
}
