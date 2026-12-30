<?php

namespace App\Http\Requests;

use App\Models\Attachment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AttachmentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Ganti nama (PUT) tidak membawa file.
        $file = $this->isMethod('put') ? [] : [
            'file' => ['bail', 'required', 'file', 'extensions:'.implode(',', Attachment::EXTENSIONS), 'max:'.intdiv(Attachment::maxBytes(), 1024)],
        ];

        return [
            ...$file,
            // Karakter terlarang di nama file Windows, awalan titik, nama perangkat, dan ekstensi PHP di tengah nama.
            'name' => ['bail', 'required', 'string', 'max:100', 'not_regex:/[<>:"\/\\\\|?*\x00-\x1F]|^\.|\.$|^(CON|PRN|AUX|NUL|COM\d|LPT\d)(\.|$)|\.ph(p\d?|tml|ar)(\.|$)/i'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'file', 'name' => 'nama file'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'Ukuran file melebihi batas '.intdiv(Attachment::maxBytes(), 1048576).' MB.',
            'file.extensions' => 'Format file ini tidak diterima.',
            'name.not_regex' => 'Nama file tidak boleh memuat < > : " / \ | ? * , diawali atau diakhiri titik, atau nama perangkat Windows, dan tidak boleh memuat .php.',
        ];
    }
}
