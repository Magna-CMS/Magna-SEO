<?php

declare(strict_types=1);

namespace Magna\Seo\Tests\Feature;

use Livewire\Livewire;
use Magna\Auth\Role;
use Magna\Seo\Filament\Resources\SeoRedirectResource\Pages\ManageSeoRedirects;
use Magna\Seo\Models\SeoRedirect;
use Magna\Seo\Redirects\MatchType;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;
use Magna\Users\UserStatus;

/**
 * Creating a redirect through the panel form.
 *
 * The target field's custom rule used to be a bare Laravel validation
 * closure in `->rules([...])`. Filament evaluates every rule entry as a
 * closure and injects its parameters by name, so the bare closure's
 * `$attribute` parameter was unresolvable and every create threw a 500
 * before validation even ran. The rule must be wrapped: an outer closure
 * Filament evaluates, returning the validation closure Laravel runs.
 */
final class RedirectFormTest extends PluginTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('magna-cms/seo');

        $this->actingAs($this->operator());
    }

    private function operator(): User
    {
        $role = Role::query()->create([
            'handle' => 'seo-operator',
            'name' => 'SEO operator',
            'is_super_admin' => true,
        ]);

        $user = User::query()->create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'password',
            'status' => UserStatus::Active->value,
        ]);

        $user->roles()->attach($role);

        return $user->refresh();
    }

    public function test_a_redirect_can_be_created_through_the_form(): void
    {
        Livewire::test(ManageSeoRedirects::class)
            ->callAction('create', data: [
                'match_type' => MatchType::Exact->value,
                'source_path' => '/old-page',
                'status_code' => 301,
                'target' => '/new-page',
                'preserve_query' => true,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $redirect = SeoRedirect::query()->where('source_path', '/old-page')->first();

        $this->assertNotNull($redirect);
        $this->assertSame('/new-page', $redirect->target);
        $this->assertSame(301, $redirect->status_code);
    }

    public function test_the_target_rule_still_rejects_a_value_that_is_neither_path_nor_url(): void
    {
        Livewire::test(ManageSeoRedirects::class)
            ->callAction('create', data: [
                'match_type' => MatchType::Exact->value,
                'source_path' => '/old-page',
                'status_code' => 301,
                'target' => 'not-a-destination',
                'preserve_query' => true,
                'is_active' => true,
            ])
            ->assertHasActionErrors(['target']);

        $this->assertSame(0, SeoRedirect::query()->count());
    }

    public function test_the_source_regex_rule_still_rejects_a_pattern_that_does_not_compile(): void
    {
        Livewire::test(ManageSeoRedirects::class)
            ->callAction('create', data: [
                'match_type' => MatchType::Regex->value,
                'source_path' => '^/old/(unclosed',
                'status_code' => 301,
                'target' => '/new-page',
                'preserve_query' => true,
                'is_active' => true,
            ])
            ->assertHasActionErrors(['source_path']);

        $this->assertSame(0, SeoRedirect::query()->count());
    }
}
