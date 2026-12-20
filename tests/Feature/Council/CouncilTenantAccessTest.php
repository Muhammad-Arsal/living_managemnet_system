<?php

namespace Tests\Feature\Council;

use App\Enums\RentalMode;
use App\Models\Council;
use App\Models\Document;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Tenancy;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouncilTenantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_council_dashboard_lists_only_read_only_tenant_columns(): void
    {
        $council = $this->makeCouncil();
        $tenant = $this->makeTenant([
            'first_name' => 'Alice',
            'last_name' => 'Harper',
            'mobile_number' => '07111111111',
            'email' => 'alice.harper@example.com',
        ]);
        $this->makeTenant([
            'first_name' => 'Ben',
            'last_name' => 'Cole',
            'mobile_number' => '07222222222',
            'email' => 'ben.cole@example.com',
        ]);

        $this->actingAs($council, 'council')
            ->get(route('council.tenants.index'))
            ->assertOk()
            ->assertSee('Alice Harper')
            ->assertSee('07111111111')
            ->assertSee('View Details')
            ->assertSee('Looking')
            ->assertSee(route('council.tenants.show', $tenant), false)
            ->assertDontSee('alice.harper@example.com')
            ->assertDontSee('Add Tenant')
            ->assertDontSee('End tenancy');

        $this->actingAs($council, 'council')
            ->get(route('council.tenants.index', ['search' => '07222222222']))
            ->assertOk()
            ->assertSee('Ben Cole')
            ->assertDontSee('Alice Harper');
    }

    public function test_council_can_view_occupancy_history_and_documents_without_property_management(): void
    {
        $council = $this->makeCouncil();
        $type = PropertyType::query()->create([
            'name' => 'House',
            'slug' => 'house',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $past = $this->makeProperty($type, 'Maple House', 'M1 1AA');
        $current = $this->makeProperty($type, 'Oak House', 'LS1 4AA');
        $tenant = $this->makeTenant();

        Tenancy::query()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $past->id,
            'started_on' => '2024-01-01',
            'ended_on' => '2024-12-01',
        ]);
        Tenancy::query()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $current->id,
            'started_on' => '2025-06-15',
        ]);

        $document = $tenant->documents()->create([
            'original_name' => 'housing-benefit.pdf',
            'disk' => 'local',
            'path' => 'documents/tenant/'.$tenant->id.'/housing-benefit.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
        ]);

        $this->actingAs($council, 'council')
            ->get(route('council.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Oak House')
            ->assertSee('Maple House')
            ->assertSee('15 Jun 2025')
            ->assertSee('01 Jan 2024')
            ->assertSee('01 Dec 2024')
            ->assertSee('housing-benefit.pdf')
            ->assertSee('View')
            ->assertSee('Download')
            ->assertDontSee('End tenancy')
            ->assertDontSee('Assign property')
            ->assertDontSee('Update Tenant')
            ->assertDontSee('Upload documents')
            ->assertDontSee('Generate from template')
            ->assertDontSee(route('admin.properties.edit', $current), false)
            ->assertSeeInOrder(['15 Jun 2025', '01 Jan 2024']);

        $this->assertInstanceOf(Document::class, $document);

        $this->actingAs($council, 'council')
            ->post(route('council.tenants.show', $tenant), [])
            ->assertMethodNotAllowed();
    }

    public function test_guest_and_other_panels_cannot_open_council_tenants(): void
    {
        $tenant = $this->makeTenant();

        $this->get(route('council.dashboard'))
            ->assertRedirect(route('council.login'));

        $this->get(route('council.tenants.index'))
            ->assertRedirect(route('council.login'));

        $this->get(route('council.tenants.show', $tenant))
            ->assertRedirect(route('council.login'));
    }

    private function makeCouncil(): Council
    {
        $council = Council::query()->create([
            'name' => 'Council User',
            'email' => 'council@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $council->profile()->create([]);

        return $council;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeTenant(array $overrides = []): Tenant
    {
        return Tenant::query()->create(array_merge([
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
        ], $overrides));
    }

    private function makeProperty(PropertyType $type, string $name, string $postcode): Property
    {
        return Property::query()->create([
            'name' => $name,
            'property_type_id' => $type->id,
            'rental_mode' => RentalMode::Whole,
            'address_line_1' => '1 Test Street',
            'city' => 'Leeds',
            'postcode' => $postcode,
            'country' => 'United Kingdom',
        ]);
    }
}
