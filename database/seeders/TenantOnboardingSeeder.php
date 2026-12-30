<?php

namespace Database\Seeders;

use App\Enums\DocumentTemplateKey;
use App\Models\Admin;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Services\Admin\DocumentGenerationService;
use App\Services\Admin\TenantOnboardingService;
use App\Support\OnboardingCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TenantOnboardingSeeder extends Seeder
{
    private TenantOnboardingService $onboarding;

    private DocumentGenerationService $documents;

    private OnboardingCatalog $catalog;

    private string $actorName = 'Sarah Mitchell';

    public function run(): void
    {
        $this->onboarding = app(TenantOnboardingService::class);
        $this->documents = app(DocumentGenerationService::class);
        $this->catalog = app(OnboardingCatalog::class);

        if (! Tenant::query()->where('email', 'alice.harper@example.com')->exists()) {
            $this->command?->warn('Demo tenants missing. Run DemoDataSeeder first.');

            return;
        }

        $staff = Staff::query()->where('email', 'sarah.mitchell@example.com')->where('is_active', true)->first()
            ?? Staff::query()->where('email', 'staff@example.com')->first();
        $admin = Admin::query()->where('is_active', true)->orderBy('id')->first();

        if (! $staff && ! $admin) {
            $this->command?->error('No admin or staff account available to start demo onboarding.');

            return;
        }

        Auth::guard('admin')->logout();
        if ($staff) {
            Auth::guard('staff')->setUser($staff);
            $this->actorName = (string) $staff->name;
        } else {
            Auth::guard('admin')->setUser($admin);
            $this->actorName = (string) $admin->name;
        }

        try {
            $this->seedInProgress();
            $this->seedConditionalRisk();
            $this->seedCompleted();
        } finally {
            Auth::guard('staff')->logout();
            Auth::guard('admin')->logout();
        }

        $this->command?->info('Onboarding demo ready: Alice Harper in progress, Daniel Price on the staff-only risk step, Chloe Nguyen completed. Ben Foster is left not started.');
    }

    private function seedInProgress(): void
    {
        $tenant = $this->demoTenant('alice.harper@example.com', '1992-04-18', 'QQ123456C');
        if (! $tenant || $this->alreadyStarted($tenant)) {
            return;
        }

        $onboarding = $this->onboarding->startOrResume($tenant);

        foreach ([1 => 'RH22', 2 => 'RH4', 3 => 'RH1'] as $step => $code) {
            $this->saveStep($tenant, $onboarding, $step, 'continue', [
                $code => $this->demoFields($tenant, $code, false),
            ], $step === 1 ? $this->idAttachments() : []);
            $onboarding = $onboarding->refresh();
        }

        $this->saveStep($tenant, $onboarding, 4, 'continue', [
            'RH9' => $this->demoFields($tenant, 'RH9', false),
        ], [], ['rh10_concerns' => 'no']);

        $onboarding = $onboarding->refresh();
        $draft = $this->demoFields($tenant, 'RH2', false);
        $draft['total_core_rent'] = '';
        $draft['license_begins_on'] = '';
        $this->saveStep($tenant, $onboarding, 5, 'save', [
            'RH2' => $draft,
        ]);
    }

    private function seedConditionalRisk(): void
    {
        $tenant = $this->demoTenant('daniel.price@example.com', '1988-11-02', 'QQ123457C');
        if (! $tenant || $this->alreadyStarted($tenant)) {
            return;
        }

        $onboarding = $this->onboarding->startOrResume($tenant);

        foreach ([1 => 'RH22', 2 => 'RH4', 3 => 'RH1'] as $step => $code) {
            $this->saveStep($tenant, $onboarding, $step, 'continue', [
                $code => $this->demoFields($tenant, $code, false),
            ], $step === 1 ? $this->idAttachments() : []);
            $onboarding = $onboarding->refresh();
        }

        $rh10 = $this->demoFields($tenant, 'RH10', false);
        $this->saveStep($tenant, $onboarding, 4, 'save', [
            'RH9' => $this->demoFields($tenant, 'RH9', false),
            'RH10' => $rh10,
        ], [], ['rh10_concerns' => 'yes']);
    }

    private function seedCompleted(): void
    {
        $tenant = $this->demoTenant('chloe.nguyen@example.com', '1995-07-09', 'QQ123458C');
        if (! $tenant || $this->alreadyStarted($tenant)) {
            return;
        }

        $this->storeDemoSignature($tenant);
        $tenant->refresh();

        $onboarding = $this->onboarding->startOrResume($tenant);
        $steps = [
            1 => ['RH22'],
            2 => ['RH4'],
            3 => ['RH1'],
            4 => ['RH9'],
            5 => ['RH2'],
            6 => ['RH21'],
            7 => ['RH3'],
            8 => ['RH7'],
            9 => [],
            10 => ['RH5'],
            11 => ['RH19'],
            12 => ['RH11'],
        ];

        foreach ($steps as $step => $codes) {
            $documents = [];
            foreach ($codes as $code) {
                $documents[$code] = $this->demoFields($tenant, $code, true);
            }

            $decisions = [];
            if ($step === 4) {
                $decisions['rh10_concerns'] = 'no';
            }
            if ($step === 9) {
                $decisions['rh6_no_benefit_month'] = 'no';
            }

            $this->saveStep(
                $tenant,
                $onboarding->refresh(),
                $step,
                'continue',
                $documents,
                $step === 1 ? $this->idAttachments() : [],
                $decisions,
            );
        }
    }

    private function demoTenant(string $email, string $dateOfBirth, string $ni): ?Tenant
    {
        $tenant = Tenant::query()->where('email', $email)->first();
        if (! $tenant || ! $tenant->currentTenancy) {
            $this->command?->warn('Skipping '.$email.' — no current tenancy.');

            return null;
        }

        $updates = [];
        if (! $tenant->date_of_birth) {
            $updates['date_of_birth'] = $dateOfBirth;
        }
        if (! filled($tenant->national_insurance_number)) {
            $updates['national_insurance_number'] = $ni;
        }
        if ($updates !== []) {
            $tenant->update($updates);
        }

        return $tenant->refresh()->load(['currentTenancy.property', 'currentTenancy.room']);
    }

    private function alreadyStarted(Tenant $tenant): bool
    {
        $tenancyId = $tenant->currentTenancy?->id;
        if (! $tenancyId) {
            return true;
        }

        $exists = TenantOnboarding::query()
            ->where('tenant_id', $tenant->id)
            ->where('tenancy_id', $tenancyId)
            ->exists();

        if ($exists) {
            $this->command?->warn($tenant->full_name.' already has onboarding — leaving that record unchanged.');
        }

        return $exists;
    }

    /**
     * @param  array<string, array<string, mixed>>  $documents
     * @param  array<string, array<string, UploadedFile>>  $attachments
     * @param  array<string, string>  $decisions
     */
    private function saveStep(
        Tenant $tenant,
        TenantOnboarding $onboarding,
        int $step,
        string $intent,
        array $documents,
        array $attachments = [],
        array $decisions = [],
    ): void {
        try {
            $this->onboarding->saveStep(
                $tenant,
                $onboarding,
                $step,
                $intent,
                $decisions + ['documents' => $documents],
                ['attachments' => $attachments],
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->implode(' ');
            throw new \RuntimeException($tenant->full_name.' step '.$step.' could not be seeded: '.$message, 0, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function demoFields(Tenant $tenant, string $code, bool $includeSignature): array
    {
        $template = $this->catalog->templateKey($code);
        if (! $template instanceof DocumentTemplateKey) {
            return [];
        }

        $resolved = $this->documents->resolveFields(
            $template,
            $tenant,
            $tenant->currentTenancy?->property,
            $tenant->currentTenancy,
        );

        $fields = [];
        foreach ($this->documents->fieldDefinitions($template) as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');
            if ($type === 'signature' || $type === 'file') {
                continue;
            }

            $current = $resolved['values'][$key] ?? null;
            if ($type !== 'score_row' && $this->filledValue($current)) {
                $fields[$key] = $current;
                continue;
            }

            $sample = $this->sampleValue($tenant, (string) $key, $definition);
            if ($type === 'score_row' && is_array($current)) {
                foreach ($sample as $column => $value) {
                    if (! $this->filledValue($current[$column] ?? null)) {
                        $current[$column] = $value;
                    }
                }
                $fields[$key] = $current;
                continue;
            }

            $fields[$key] = $sample;
        }

        foreach (['support_worker_name', 'support_worker', 'completed_by', 'staff_name', 'name_of_support_worker'] as $staffKey) {
            if (array_key_exists($staffKey, $fields) && ! $this->filledValue($fields[$staffKey])) {
                $fields[$staffKey] = $this->actorName;
            }
        }

        if ($includeSignature && $tenant->hasSignature()) {
            $fields['include_signature'] = '1';
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function sampleValue(Tenant $tenant, string $key, array $definition): mixed
    {
        $type = (string) ($definition['type'] ?? 'text');
        $label = (string) ($definition['label'] ?? $key);

        if ($type === 'checkboxes') {
            $options = array_keys($definition['options'] ?? []);
            if ($key === 'documents_completed') {
                return array_values(array_intersect(['ID-1', 'ID-5', 'ID-6'], array_map('strval', $options)));
            }

            return $options === [] ? [] : [(string) $options[0]];
        }

        if ($type === 'score_row') {
            $row = [];
            foreach (array_keys($definition['columns'] ?? []) as $column) {
                $row[$column] = match ((string) $column) {
                    'initial' => '2',
                    'item' => 'Bed',
                    'description' => 'Single bed and mattress',
                    'quantity' => '1',
                    'date' => now()->toDateString(),
                    'action' => 'Weekly welfare check agreed',
                    'support_worker_name' => $this->actorName,
                    default => '',
                };
            }

            return $row;
        }

        if (in_array($type, ['radio', 'select'], true)) {
            return $this->preferredOption($definition['options'] ?? []);
        }

        if ($type === 'date') {
            if (str_contains(strtolower($label), 'birth') && $tenant->date_of_birth) {
                return $tenant->date_of_birth->format('Y-m-d');
            }

            return now()->toDateString();
        }

        $specific = $this->specificText($tenant, $key, $label);
        if ($specific !== null) {
            return $specific;
        }

        if ($type === 'textarea') {
            return $label.' recorded for '.$tenant->full_name.' during onboarding.';
        }

        return $this->clip($label);
    }

    /**
     * @param  array<string, string>  $options
     */
    private function preferredOption(array $options): string
    {
        $keys = array_map('strval', array_keys($options));
        foreach (['Yes', 'yes', 'No', 'Female', 'Male', 'Ms', 'Mr'] as $preferred) {
            if (in_array($preferred, $keys, true)) {
                return $preferred;
            }
        }

        foreach ($keys as $key) {
            if (! in_array(strtolower($key), ['other', 'prefer not to say'], true)) {
                return $key;
            }
        }

        return $keys[0] ?? '';
    }

    private function specificText(Tenant $tenant, string $key, string $label): ?string
    {
        return match ($key) {
            'support_worker_name', 'support_worker', 'completed_by', 'staff_name', 'name_of_support_worker' => $this->actorName,
            'gender' => in_array($tenant->first_name, ['Daniel', 'Ben', 'George', 'Imran'], true) ? 'Male' : 'Female',
            'ni_number', 'national_insurance_number' => (string) $tenant->national_insurance_number,
            'contact_number', 'phone', 'mobile' => (string) $tenant->mobile_number,
            'email', 'email_address' => (string) $tenant->email,
            'height' => '165 cm',
            'shoe_size' => '5',
            'eye_colour' => 'Brown',
            'clothing_size' => '12',
            'ethnicity' => 'White British',
            'build' => 'Medium',
            'previous_address' => '8 Kirkgate, Leeds, LS2 7DJ',
            'previous_rp_landlord', 'previous_housing_provider' => 'Leeds City Council',
            'total_core_rent' => '145.00',
            'total_eligible_services_charges', 'total_eligible_service_charges' => '18.50',
            default => str_contains(strtolower($label), 'name') ? $tenant->full_name : null,
        };
    }

    /**
     * @return array<string, array<string, UploadedFile>>
     */
    private function idAttachments(): array
    {
        return [
            'RH22' => [
                'ID-1' => $this->uploadedPng('passport-photo.png'),
                'ID-5' => $this->uploadedPng('ni-proof.png'),
                'ID-6' => $this->uploadedPng('tenant-photo.png'),
            ],
        ];
    }

    private function uploadedPng(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lms-id');
        file_put_contents($path, $this->pngBytes(240, 160, [226, 232, 240]));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function storeDemoSignature(Tenant $tenant): void
    {
        if ($tenant->hasSignature()) {
            return;
        }

        $path = 'tenant-signatures/demo-'.$tenant->id.'.png';
        Storage::disk('public')->put($path, $this->signaturePng());
        $tenant->update(['signature_path' => $path]);
    }

    private function signaturePng(): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return $this->pngBytes(320, 90, [255, 255, 255]);
        }

        $image = imagecreatetruecolor(320, 90);
        $white = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, 30, 41, 59);
        imagefilledrectangle($image, 0, 0, 319, 89, $white);
        imagesetthickness($image, 2);
        imageline($image, 24, 58, 70, 28, $ink);
        imageline($image, 70, 28, 118, 62, $ink);
        imageline($image, 118, 62, 168, 24, $ink);
        imageline($image, 168, 24, 230, 54, $ink);
        imageline($image, 230, 54, 292, 36, $ink);

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function pngBytes(int $width, int $height, array $rgb): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==') ?: '';
        }

        $image = imagecreatetruecolor($width, $height);
        $fill = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $fill);
        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    private function filledValue(mixed $value): bool
    {
        if (is_array($value)) {
            return $value !== [];
        }

        return is_string($value) ? trim($value) !== '' : $value !== null && $value !== '';
    }

    private function clip(string $value): string
    {
        return mb_substr($value, 0, 180);
    }
}
