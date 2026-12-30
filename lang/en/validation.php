<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':Attribute must be accepted.',
    'accepted_if' => ':Attribute must be accepted when :other is :value.',
    'active_url' => ':Attribute must be a valid URL.',
    'after' => ':Attribute must be a date after :date.',
    'after_or_equal' => ':Attribute must be a date after or equal to :date.',
    'alpha' => ':Attribute must only contain letters.',
    'alpha_dash' => ':Attribute must only contain letters, numbers, dashes, and underscores.',
    'alpha_num' => ':Attribute must only contain letters and numbers.',
    'any_of' => ':Attribute is invalid.',
    'array' => ':Attribute must be an array.',
    'array_keys' => ':Attribute must only contain the following keys: :values.',
    'ascii' => ':Attribute must only contain single-byte alphanumeric characters and symbols.',
    'base64' => ':Attribute must be a valid Base64 string.',
    'before' => ':Attribute must be a date before :date.',
    'before_or_equal' => ':Attribute must be a date before or equal to :date.',
    'between' => [
        'array' => ':Attribute must have between :min and :max items.',
        'file' => ':Attribute must be between :min and :max kilobytes.',
        'numeric' => ':Attribute must be between :min and :max.',
        'string' => ':Attribute must be between :min and :max characters.',
    ],
    'boolean' => ':Attribute must be true or false.',
    'can' => ':Attribute contains an unauthorized value.',
    'confirmed' => ':Attribute confirmation does not match.',
    'contains' => ':Attribute is missing a required value.',
    'current_password' => 'The password is incorrect.',
    'date' => ':Attribute must be a valid date.',
    'date_equals' => ':Attribute must be a date equal to :date.',
    'date_format' => ':Attribute must match the format :format.',
    'decimal' => ':Attribute must have :decimal decimal places.',
    'declined' => ':Attribute must be declined.',
    'declined_if' => ':Attribute must be declined when :other is :value.',
    'different' => ':Attribute and :other must be different.',
    'digits' => ':Attribute must be :digits digits.',
    'digits_between' => ':Attribute must be between :min and :max digits.',
    'dimensions' => ':Attribute has invalid image dimensions.',
    'distinct' => ':Attribute has a duplicate value.',
    'doesnt_contain' => ':Attribute must not contain any of the following: :values.',
    'doesnt_end_with' => ':Attribute must not end with one of the following: :values.',
    'doesnt_start_with' => ':Attribute must not start with one of the following: :values.',
    'email' => ':Attribute must be a valid email address.',
    'encoding' => ':Attribute must be encoded in :encoding.',
    'ends_with' => ':Attribute must end with one of the following: :values.',
    'enum' => 'Select a valid :attribute.',
    'exists' => 'Select a valid :attribute.',
    'extensions' => ':Attribute must have one of the following extensions: :values.',
    'file' => ':Attribute must be a file.',
    'filled' => ':Attribute must have a value.',
    'gt' => [
        'array' => ':Attribute must have more than :value items.',
        'file' => ':Attribute must be greater than :value kilobytes.',
        'numeric' => ':Attribute must be greater than :value.',
        'string' => ':Attribute must be greater than :value characters.',
    ],
    'gte' => [
        'array' => ':Attribute must have :value items or more.',
        'file' => ':Attribute must be greater than or equal to :value kilobytes.',
        'numeric' => ':Attribute must be greater than or equal to :value.',
        'string' => ':Attribute must be greater than or equal to :value characters.',
    ],
    'hex_color' => ':Attribute must be a valid hexadecimal color.',
    'image' => ':Attribute must be an image.',
    'in' => 'Select a valid :attribute.',
    'in_array' => ':Attribute must exist in :other.',
    'in_array_keys' => ':Attribute must contain at least one of the following keys: :values.',
    'integer' => ':Attribute must be an integer.',
    'ip' => ':Attribute must be a valid IP address.',
    'ipv4' => ':Attribute must be a valid IPv4 address.',
    'ipv6' => ':Attribute must be a valid IPv6 address.',
    'json' => ':Attribute must be a valid JSON string.',
    'list' => ':Attribute must be a list.',
    'lowercase' => ':Attribute must be lowercase.',
    'lt' => [
        'array' => ':Attribute must have less than :value items.',
        'file' => ':Attribute must be less than :value kilobytes.',
        'numeric' => ':Attribute must be less than :value.',
        'string' => ':Attribute must be less than :value characters.',
    ],
    'lte' => [
        'array' => ':Attribute must not have more than :value items.',
        'file' => ':Attribute must be less than or equal to :value kilobytes.',
        'numeric' => ':Attribute must be less than or equal to :value.',
        'string' => ':Attribute must be less than or equal to :value characters.',
    ],
    'mac_address' => ':Attribute must be a valid MAC address.',
    'max' => [
        'array' => ':Attribute must not have more than :max items.',
        'file' => ':Attribute must not be greater than :max kilobytes.',
        'numeric' => ':Attribute must not be greater than :max.',
        'string' => ':Attribute must not be greater than :max characters.',
    ],
    'max_digits' => ':Attribute must not have more than :max digits.',
    'mimes' => ':Attribute must be a file of type: :values.',
    'mimetypes' => ':Attribute must be a file of type: :values.',
    'min' => [
        'array' => ':Attribute must have at least :min items.',
        'file' => ':Attribute must be at least :min kilobytes.',
        'numeric' => ':Attribute must be at least :min.',
        'string' => ':Attribute must be at least :min characters.',
    ],
    'min_digits' => ':Attribute must have at least :min digits.',
    'missing' => ':Attribute must be missing.',
    'missing_if' => ':Attribute must be missing when :other is :value.',
    'missing_unless' => ':Attribute must be missing unless :other is :value.',
    'missing_with' => ':Attribute must be missing when :values is present.',
    'missing_with_all' => ':Attribute must be missing when :values are present.',
    'multiple_of' => ':Attribute must be a multiple of :value.',
    'not_in' => 'Select a valid :attribute.',
    'not_regex' => ':Attribute format is invalid.',
    'numeric' => ':Attribute must be a number.',
    'password' => [
        'letters' => ':Attribute must contain at least one letter.',
        'mixed' => ':Attribute must contain at least one uppercase and one lowercase letter.',
        'numbers' => ':Attribute must contain at least one number.',
        'symbols' => ':Attribute must contain at least one symbol.',
        'uncompromised' => 'This :attribute has appeared in a data leak. Please choose a different :attribute.',
    ],
    'present' => ':Attribute must be present.',
    'present_if' => ':Attribute must be present when :other is :value.',
    'present_unless' => ':Attribute must be present unless :other is :value.',
    'present_with' => ':Attribute must be present when :values is present.',
    'present_with_all' => ':Attribute must be present when :values are present.',
    'prohibited' => ':Attribute is prohibited.',
    'prohibited_if' => ':Attribute is prohibited when :other is :value.',
    'prohibited_if_accepted' => ':Attribute is prohibited when :other is accepted.',
    'prohibited_if_declined' => ':Attribute is prohibited when :other is declined.',
    'prohibited_unless' => ':Attribute is prohibited unless :other is in :values.',
    'prohibits' => ':Attribute prohibits :other from being present.',
    'regex' => ':Attribute format is invalid.',
    'required' => ':Attribute is required.',
    'required_array_keys' => ':Attribute must contain entries for: :values.',
    'required_if' => ':Attribute is required when :other is :value.',
    'required_if_accepted' => ':Attribute is required when :other is accepted.',
    'required_if_declined' => ':Attribute is required when :other is declined.',
    'required_unless' => ':Attribute is required unless :other is in :values.',
    'required_with' => ':Attribute is required when :values is present.',
    'required_with_all' => ':Attribute is required when :values are present.',
    'required_without' => ':Attribute is required when :values is not present.',
    'required_without_all' => ':Attribute is required when none of :values are present.',
    'same' => ':Attribute must match :other.',
    'size' => [
        'array' => ':Attribute must contain :size items.',
        'file' => ':Attribute must be :size kilobytes.',
        'numeric' => ':Attribute must be :size.',
        'string' => ':Attribute must be :size characters.',
    ],
    'starts_with' => ':Attribute must start with one of the following: :values.',
    'string' => ':Attribute must be a string.',
    'timezone' => ':Attribute must be a valid timezone.',
    'unique' => ':Attribute is already in use.',
    'uploaded' => ':Attribute failed to upload.',
    'uppercase' => ':Attribute must be uppercase.',
    'url' => ':Attribute must be a valid URL.',
    'ulid' => ':Attribute must be a valid ULID.',
    'uuid' => ':Attribute must be a valid UUID.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'documents' => [
            'required' => 'Choose at least one document to upload.',
        ],
        'images' => [
            'required' => 'Choose at least one photo to upload.',
        ],
        'started_on' => [
            'required' => 'Move-in date is required.',
            'date' => 'Enter a valid move-in date.',
        ],
        'ended_on' => [
            'required' => 'End date is required.',
            'date' => 'Enter a valid end date.',
        ],
        'room_id' => [
            'required' => 'Room is required.',
        ],
        'property_id' => [
            'required' => 'Property is required.',
        ],
        'tenant_id' => [
            'required' => 'Tenant is required.',
        ],
        'visits_per_week' => [
            'required' => 'Support visits per week is required.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [
        'first_name' => 'first name',
        'last_name' => 'last name',
        'mobile_number' => 'mobile number',
        'date_of_birth' => 'date of birth',
        'national_insurance_number' => 'National Insurance number',
        'property_id' => 'property',
        'property_type_id' => 'property type',
        'room_id' => 'room',
        'tenant_id' => 'tenant',
        'started_on' => 'move-in date',
        'ended_on' => 'end date',
        'visits_per_week' => 'support sessions per week',
        'housing_checks_per_week' => 'housing management checks per week',
        'support_staff_id' => 'support worker',
        'visited_on' => 'visit date',
        'rental_mode' => 'rental mode',
        'maintenance_responsibility' => 'maintenance cover',
        'address_line_1' => 'address line 1',
        'address_line_2' => 'address line 2',
        'address_line_3' => 'address line 3',
        'city' => 'city / town',
        'is_active' => 'active status',
        'sort_order' => 'sort order',
        'diary_color' => 'diary colour',
        'job_title' => 'job title',
        'password_confirmation' => 'password confirmation',
        'current_password' => 'current password',
        'admin_email' => 'admin email',
        'from_email' => 'from email',
        'site_name' => 'site name',
        'html_content' => 'email content',
        'email_type' => 'email type',
        'ticket_type_id' => 'ticket type',
        'ticket_priority_id' => 'ticket priority',
        'assignee_id' => 'assignee',
        'event_type_id' => 'event type',
        'start_at' => 'start',
        'end_at' => 'end',
        'assigned_admin_ids' => 'assigned admins',
        'assigned_admin_ids.*' => 'assigned admin',
        'assigned_staff_ids' => 'assigned staff',
        'assigned_staff_ids.*' => 'assigned staff member',
        'is_private' => 'private',
        'is_recurring' => 'repeat',
        'recurrence_frequency' => 'frequency',
        'repeat_until' => 'repeat until',
        'reported_by_tenant_id' => 'reported by',
        'reported_at' => 'when reported',
        'office_notes' => 'office notes',
        'job_on' => 'job date',
        'estimated_cost' => 'estimated cost',
        'access_details' => 'access details',
        'follow_up_on' => 'follow-up date',
        'current_address' => 'current address',
        'move_in_by' => 'move-in by',
        'referral_organisation_id' => 'organisation',
        'client_base' => 'client base',
        'contacts.*.name' => 'contact name',
        'contacts.*.phone' => 'contact phone',
        'contacts.*.email' => 'contact email',
        'rooms.*.name' => 'room name',
        'documents.*' => 'document',
        'document_names.*' => 'document name',
        'images.*' => 'image',
        'photos.*' => 'photo',
        'attachments.*' => 'attachment',
        'include_signature' => 'include signature',
        'remove_signature' => 'remove signature',
        'tenancy_id' => 'tenancy',
        'lock_version' => 'form version',
        'rh10_concerns' => 'risk assessment concerns',
        'rh6_no_benefit_month' => 'no-benefit month',
    ],

];
