<?php

declare(strict_types=1);

use Livewire\Livewire;
use Magna\Auth\Role;
use Magna\Seo\Filament\Pages\SeoSettingsPage;
use Magna\Seo\Settings\SeoSettings;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

uses(PluginTestCase::class);

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/seo');
});

function seoUserWith(string ...$permissions): User
{
    $role = Role::factory()->create();
    foreach ($permissions as $permission) {
        $role->grant($permission);
    }
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('asks for seo.integrations.manage separately from seo.settings.manage', function (): void {
    $this->actingAs(seoUserWith('seo.settings.manage'));
    expect(SeoSettingsPage::canManageIntegrations())->toBeFalse();

    $this->actingAs(seoUserWith('seo.settings.manage', 'seo.integrations.manage'));
    expect(SeoSettingsPage::canManageIntegrations())->toBeTrue();
});

it('keeps stored integration credentials when the saver lacks seo.integrations.manage', function (): void {
    $settings = SeoSettings::get();
    $settings->crux_api_key = 'stored-key';
    $settings->save();

    $this->actingAs(seoUserWith('seo.settings.manage'));

    Livewire::test(SeoSettingsPage::class)
        ->set('data.crux_api_key', 'attacker-key')
        ->set('data.site_name', 'Renamed')
        ->call('save');

    $fresh = SeoSettings::get();
    expect($fresh->crux_api_key)->toBe('stored-key')->and($fresh->site_name)->toBe('Renamed');
});
