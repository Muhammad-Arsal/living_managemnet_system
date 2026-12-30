<?php

namespace Tests\Feature;

use App\Http\Requests\Backend\Admin\Referral\SaveReferralOrganisationRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ErrorMessageTest extends TestCase
{
    public function test_errors_on_repeated_rows_say_which_row(): void
    {
        $request = new SaveReferralOrganisationRequest;

        $errors = Validator::make(
            ['name' => 'Org', 'status' => 'active', 'contacts' => [['email' => 'ok@example.com'], ['email' => 'wrong']]],
            ['contacts.*.email' => ['email']],
            [],
            $request->attributes(),
        )->errors()->all();

        $this->assertCount(1, $errors);
        $this->assertStringContainsStringIgnoringCase('email of contact 2', $errors[0]);
    }

    public function test_empty_uploads_say_what_to_choose(): void
    {
        $errors = Validator::make([], ['documents' => ['required'], 'images' => ['required']])->errors()->all();

        $this->assertSame(['Choose at least one document to upload.', 'Choose at least one photo to upload.'], $errors);
    }
}
