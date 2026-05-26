<?php

namespace App\Http\Requests;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel'    => ['required', Rule::enum(Channel::class)],
            'priority'   => ['nullable', Rule::enum(Priority::class)],
            'message'    => ['required', 'string', 'min:1', 'max:4096'],
            'subject'    => ['nullable', 'string', 'max:255'],
            'recipients' => ['required', 'array', 'min:1', 'max:10000'],
            'recipients.*'                    => ['required', 'array'],
            'recipients.*.subscriber_id'      => ['required', 'string', 'max:128'],
            'recipients.*.address'            => ['required', 'string', 'max:320'],
            'requested_by' => ['nullable', 'string', 'max:128'],
        ];
    }

    public function channel(): Channel
    {
        return Channel::from($this->string('channel'));
    }

    public function priority(): Priority
    {
        $value = $this->input('priority');
        return $value ? Priority::from($value) : Priority::Marketing;
    }

    public function message(): string
    {
        return (string) $this->input('message');
    }

    public function subject(): ?string
    {
        return $this->input('subject');
    }

    /** @return array<int, array{subscriber_id:string,address:string}> */
    public function recipients(): array
    {
        return array_map(
            static fn (array $r) => [
                'subscriber_id' => (string) $r['subscriber_id'],
                'address'       => (string) $r['address'],
            ],
            (array) $this->input('recipients', [])
        );
    }

    public function requestedBy(): ?string
    {
        return $this->input('requested_by');
    }
}
