<?php

namespace App\Http\Requests\Api;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class CatalogRequest extends FormRequest
{
    protected function field(string ...$rules): array
    {
        return [...($this->isMethod('POST') ? [] : ['sometimes']), 'bail', 'required', ...$rules];
    }

    protected function imageRules(string $field): array
    {
        if ($this->hasFile($field)) {
            return $this->field('image', 'mimes:jpg,jpeg,png,webp', 'max:5120');
        }

        // JSON can reuse an existing public image, never a private path or URL.
        return [...$this->field('string', 'max:255'), function (string $key, string $path, Closure $fail) {
            if (! preg_match('~\A(?:[\w-]+/)*[\w.-]+\.(?:jpe?g|png|webp)\z~i', $path)
                || ! Storage::disk('public')->exists($path)) {
                $fail('Pilih gambar yang ada di disk public atau unggah file gambar.');
            }
        }];
    }

    public function saveRecord(Model $record, string $image): void
    {
        $data = $this->validated();
        if ($data === []) {
            throw ValidationException::withMessages(['data' => 'Kirim setidaknya satu kolom yang dapat diubah.']);
        }

        if (isset($data['name']) && Str::slug($data['name']) === '') {
            throw ValidationException::withMessages(['name' => 'Nama harus menghasilkan slug yang valid.']);
        }

        $record->fill($data);
        if (strlen($record->slug) > 255) {
            throw ValidationException::withMessages(['name' => 'Slug terlalu panjang.']);
        }

        $uploaded = null;
        if ($this->hasFile($image)) {
            $uploaded = $this->file($image)->storePublicly('catalog', 'public');
            abort_if(! $uploaded, 500, 'Gambar gagal disimpan.');
            $record->{$image} = $uploaded;
        }

        try {
            $record->saveOrFail();
        } catch (\Throwable $e) {
            if ($uploaded) {
                Storage::disk('public')->delete($uploaded);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Slug sudah digunakan. Pilih nama lain.']);
            }
            throw $e;
        }
    }
}
