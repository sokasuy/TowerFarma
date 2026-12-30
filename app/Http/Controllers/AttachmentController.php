<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttachmentRequest;
use App\Models\Attachment;
use App\Models\Purchasing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Satu controller untuk semua pemilik lampiran; pemiliknya selalu diambil dari route, bukan dari input.
 */
class AttachmentController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        [, , $route, $form, $column] = Attachment::OWNERS[$this->parameter($request)];

        return view('attachments.index', [
            'owner' => $owner,
            'code' => (string) $owner->getAttribute($column),
            'route' => $route,
            'form' => $form,
            'attachments' => Attachment::ownedBy($owner)->orderBy('rid')->get(),
            'maxBytes' => Attachment::maxBytes(),
            'locked' => $this->locked($owner),
        ]);
    }

    public function upload(AttachmentRequest $request): JsonResponse
    {
        $owner = $this->owner($request);
        $file = $request->file('file');
        assert($file instanceof UploadedFile);

        $name = trim($request->string('name')->toString()).'.'.Str::lower($file->getClientOriginalExtension());
        $directory = Attachment::directoryFor($owner);
        $disk = Storage::disk('attachment');

        $taken = Attachment::ownedBy($owner)->whereRaw('lower(namafile) = ?', [Str::lower($name)])->exists();

        if ($taken || $disk->exists("{$directory}/{$name}")) {
            throw ValidationException::withMessages(['name' => 'Nama file tersebut sudah dipakai di data ini.']);
        }

        // Folder lampiran bisa berada di dalam web root Apache: tutup akses langsung tanpa login.
        if (! $disk->exists('.htaccess')) {
            $disk->put('.htaccess', "Require all denied\n");
        }

        // Baris dulu: kunci utama pathtofile menghentikan upload kembar sebelum menimpa file.
        DB::transaction(function () use ($request, $owner, $disk, $directory, $file, $name) {
            Attachment::createFor($owner, [
                'keterangan' => $request->validated('keterangan'),
                'pathtofile' => Attachment::storedPath($disk->path("{$directory}/{$name}")),
                'namafile' => $name,
                'userid' => $request->user()->auditName(),
            ]);

            $disk->putFileAs($directory, $file, $name);
        });

        return response()->json(['namafile' => $name], 201);
    }

    public function update(AttachmentRequest $request): JsonResponse
    {
        $attachment = $this->attachment($request);
        $this->refuseIfLocked($request);
        $disk = Storage::disk('attachment');
        $from = $attachment->diskPath();

        abort_unless($from !== null && $disk->exists($from), 404, 'File lampiran tidak ditemukan.');

        $name = trim($request->string('name')->toString()).'.'.$attachment->extension();
        $to = dirname($from).'/'.$name;

        if ($name === $attachment->namafile) {
            return response()->json(['namafile' => $name]);
        }

        // Ganti huruf besar kecil saja menunjuk file yang sama di Windows, jadi bukan nama kembar.
        $taken = Str::lower($name) !== Str::lower($attachment->namafile)
            && (Attachment::ownedBy($this->owner($request))->whereRaw('lower(namafile) = ?', [Str::lower($name)])->exists() || $disk->exists($to));

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Nama file tersebut sudah dipakai di data ini.']);
        }

        DB::transaction(function () use ($attachment, $request, $disk, $from, $to, $name) {
            $attachment->forceFill([
                'namafile' => $name,
                'pathtofile' => Attachment::storedPath($disk->path($to)),
                'userid' => $request->user()->auditName(),
                'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
            ])->save();

            $disk->move($from, $to);
        });

        return response()->json(['namafile' => $name]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $attachment = $this->attachment($request);
        $this->refuseIfLocked($request);
        $disk = Storage::disk('attachment');
        $path = $attachment->diskPath();

        // File dihapus terakhir: kalau gagal, barisnya batal terhapus.
        DB::transaction(function () use ($attachment, $disk, $path) {
            $attachment->delete();

            if ($path !== null && $disk->exists($path)) {
                $disk->delete($path);
            }
        });

        return response()->json();
    }

    public function show(Request $request): BinaryFileResponse
    {
        $attachment = $this->attachment($request);
        $disk = Storage::disk('attachment');
        $path = $attachment->diskPath();

        abort_unless($path !== null && $disk->exists($path), 404, 'File lampiran tidak ditemukan.');

        $type = Attachment::PREVIEWS[$attachment->extension()] ?? null;
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        $response = $type === null || $request->boolean('download')
            ? response()->download($disk->path($path), $attachment->namafile, $headers)
            : response()->file($disk->path($path), [...$headers, 'Content-Type' => $type]);

        return $response->setPrivate();
    }

    /**
     * Hanya lampiran milik data di route; milik data lain dianggap tidak ada.
     */
    private function attachment(Request $request): Attachment
    {
        $parameters = $request->route()?->parameters() ?? [];

        return Attachment::ownedBy($this->owner($request))->where('rid', (int) $parameters['attachment'])->firstOrFail();
    }

    /**
     * Lampiran pembelian yang sudah dibayar hanya bisa ditambah.
     */
    private function locked(Model $owner): bool
    {
        return $owner instanceof Purchasing && $owner->isPaid();
    }

    private function refuseIfLocked(Request $request): void
    {
        if ($this->locked($this->owner($request))) {
            throw ValidationException::withMessages(['attachment' => 'Faktur sudah dibayar: lampiran tidak bisa dihapus atau diganti namanya.']);
        }
    }

    private function parameter(Request $request): string
    {
        return (string) ($request->route()?->parameterNames()[0] ?? '');
    }

    private function owner(Request $request): Model
    {
        $parameter = $this->parameter($request);
        $model = new (Attachment::OWNERS[$parameter][0]);

        $owner = $model->resolveRouteBinding((string) ($request->route()?->parameters()[$parameter] ?? '')) ?? abort(404);

        // Data lama tanpa kode atau nama tidak boleh berbagi lampiran.
        abort_if((string) $owner->getAttribute(Attachment::OWNERS[$parameter][4]) === '', 404);

        return $owner;
    }
}
