<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Manufacturer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('attachment');
    }

    private function signIn(bool $canUpdate = true, bool $canDelete = true): void
    {
        foreach (Attachment::OWNERS as [, , , $form]) {
            DB::table('msroleright')->updateOrInsert(['role' => 'admin', 'formname' => $form], ['melihat' => true, 'memperbaharui' => $canUpdate, 'menghapus' => $canDelete]);
        }

        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    /**
     * Nilai pathtofile yang diharapkan: disk palsu berada di dalam root project.
     */
    private function fromRoot(string $path): string
    {
        return 'storage/framework/testing/disks/attachment/'.$path;
    }

    private function item(string $code = 'PRCTML'): Item
    {
        return Item::create(['kodeitem' => $code, 'namaitem' => "ITEM {$code}", 'kodetipe' => 'x', 'kodekategori' => 'x', 'kodejenis' => 'x', 'userid' => 'x']);
    }

    private function upload(string $route, Model $owner, string $file = 'asli.PDF', string $name = 'Kontrak 2026')
    {
        return $this->postJson(route("{$route}.attachments.upload", $owner), [
            'file' => UploadedFile::fake()->create($file, 5),
            'name' => $name,
            'keterangan' => 'catatan',
        ]);
    }

    public function test_every_owner_stores_its_files_in_its_own_folder_and_serves_them(): void
    {
        $this->signIn();
        $owners = [
            'employees/FormMasterKaryawan/F2601010000' => Employee::factory()->create(['idk' => 'F2601010000']),
            'items/FormMasterItem/PRCTML' => $this->item(),
            'suppliers/FormMasterSupplier/DX' => Supplier::create(['kodesupplier' => 'DX', 'namasupplier' => 'DEXA', 'userid' => 'x']),
            'manufacturers/FormMasterPabrik/KIMIA FARMA' => Manufacturer::create(['namapabrik' => 'KIMIA FARMA', 'userid' => 'x']),
        ];

        foreach ($owners as $expected => $owner) {
            [$route, $form, $code] = explode('/', $expected);

            $this->upload($route, $owner)->assertCreated();

            $attachment = Attachment::ownedBy($owner)->sole();
            $path = "attachmentmaster/{$form}/{$code}/Kontrak 2026.pdf";
            Storage::disk('attachment')->assertExists($path);
            $this->assertSame(
                [$code, 'Kontrak 2026.pdf', 'catatan', 'Sari', $this->fromRoot($path)],
                [$attachment->kode, $attachment->namafile, $attachment->keterangan, $attachment->userid, $attachment->pathtofile],
            );
            $this->get(route("{$route}.attachments.index", $owner))->assertOk()->assertSee('Kontrak 2026.pdf');
            $this->get(route("{$route}.attachments.show", [$owner, $attachment->rid]))->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->get(route("{$route}.attachments.show", [$owner, $attachment->rid, 'download' => 1]))->assertDownload('Kontrak 2026.pdf');
        }

        Storage::disk('attachment')->assertExists('.htaccess');
    }

    public function test_an_attachment_is_only_reachable_through_the_record_that_owns_it(): void
    {
        $this->signIn();
        $owner = $this->item();
        $other = $this->item('LN');
        $supplier = Supplier::create(['kodesupplier' => 'PRCTML', 'namasupplier' => 'SAMA KODE', 'userid' => 'x']);
        $this->upload('items', $owner)->assertCreated();
        $rid = Attachment::sole()->rid;

        $this->get(route('items.attachments.show', [$other, $rid]))->assertNotFound();
        $this->get(route('suppliers.attachments.show', [$supplier, $rid]))->assertNotFound();
        $this->get(route('items.attachments.index', $other))->assertDontSee('Kontrak 2026.pdf');
    }

    public function test_viewing_needs_melihat_and_uploading_needs_memperbaharui(): void
    {
        $item = $this->item();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('items.attachments.index', $item))->assertForbidden();
        $this->get(route('items.attachments.show', [$item, 1]))->assertForbidden();

        $this->signIn(canUpdate: false);
        $this->get(route('items.attachments.index', $item))->assertOk()->assertDontSee('Tambah lampiran');
        $this->upload('items', $item)->assertForbidden();
        $this->assertDatabaseCount('attachmentmaster', 0);
    }

    public function test_an_existing_file_is_never_overwritten(): void
    {
        $this->signIn();
        $item = $this->item();
        $this->upload('items', $item)->assertCreated();

        $this->upload('items', $item, name: 'KONTRAK 2026')->assertJsonValidationErrorFor('name');

        $this->assertDatabaseCount('attachmentmaster', 1);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidUploads(): array
    {
        return [
            'halaman web' => ['jahat.html', 'a', 'file'],
            'skrip' => ['jahat.php', 'a', 'file'],
            'svg' => ['jahat.svg', 'a', 'file'],
            'nama dengan path' => ['a.pdf', '../a', 'name'],
            'nama perangkat' => ['a.pdf', 'CON', 'name'],
            'awalan titik' => ['a.pdf', '.htaccess', 'name'],            'nama perangkat berspasi' => ['a.pdf', ' CON ', 'name'],            'ekstensi php di tengah' => ['a.pdf', 'shell.php', 'name'],
        ];
    }

    #[DataProvider('invalidUploads')]
    public function test_invalid_uploads_are_rejected(string $file, string $name, string $field): void
    {
        $this->signIn();

        $this->upload('items', $this->item(), $file, $name)->assertJsonValidationErrorFor($field);

        $this->assertDatabaseCount('attachmentmaster', 0);
    }

    public function test_a_path_outside_the_attachment_folder_is_never_served(): void
    {
        $this->signIn();
        $item = $this->item();
        Storage::disk('attachment')->put('rahasia.txt', 'x');
        $attachment = Attachment::create(['kode' => 'PRCTML', 'groupdata' => 'FormMasterItem', 'pathtofile' => base_path('.env'), 'namafile' => 'a.txt', 'userid' => 'x']);

        $this->get(route('items.attachments.show', [$item, $attachment->rid]))->assertNotFound();
    }

    public function test_a_code_unsafe_for_windows_still_gets_its_own_folder(): void
    {
        $this->signIn();
        $reserved = $this->item('PRN');
        $slash = Manufacturer::create(['namapabrik' => 'PT A/B', 'userid' => 'x']);
        $underscore = Manufacturer::create(['namapabrik' => 'PT A_B', 'userid' => 'x']);

        $this->upload('items', $reserved)->assertCreated();
        $this->upload('manufacturers', $slash)->assertCreated();
        $this->upload('manufacturers', $underscore)->assertCreated();

        $this->assertStringContainsString('/FormMasterItem/PRN~', Attachment::ownedBy($reserved)->sole()->pathtofile);
        $this->assertNotSame(Attachment::directoryFor($slash), Attachment::directoryFor($underscore));
    }

    public function test_a_saved_attachment_can_be_renamed_keeping_its_extension(): void
    {
        $this->signIn();
        $item = $this->item();
        $this->upload('items', $item)->assertCreated();
        $this->upload('items', $item, name: 'Lain')->assertCreated();
        $rid = Attachment::where('namafile', 'Kontrak 2026.pdf')->value('rid');
        $url = route('items.attachments.update', [$item, $rid]);
        $disk = Storage::disk('attachment');

        $this->putJson($url, ['name' => 'lain'])->assertJsonValidationErrorFor('name');
        $this->putJson($url, ['name' => '../x'])->assertJsonValidationErrorFor('name');
        $this->putJson($url, ['name' => 'KONTRAK 2026'])->assertOk();
        $this->putJson($url, ['name' => 'Final'])->assertOk();

        $attachment = Attachment::findOrFail($rid);
        $this->assertSame(['Final.pdf', $this->fromRoot('attachmentmaster/FormMasterItem/PRCTML/Final.pdf')], [$attachment->namafile, $attachment->pathtofile]);
        $this->get(route('items.attachments.index', $item))->assertOk()->assertSee('Terakhir diubah');
        $disk->assertExists('attachmentmaster/FormMasterItem/PRCTML/Final.pdf');
        $disk->assertMissing('attachmentmaster/FormMasterItem/PRCTML/Kontrak 2026.pdf');
    }

    public function test_deleting_removes_the_row_and_the_file(): void
    {
        $this->signIn();
        $item = $this->item();
        $this->upload('items', $item)->assertCreated();

        $this->deleteJson(route('items.attachments.destroy', [$item, Attachment::sole()->rid]))->assertOk();

        $this->assertDatabaseCount('attachmentmaster', 0);
        Storage::disk('attachment')->assertMissing('attachmentmaster/FormMasterItem/PRCTML/Kontrak 2026.pdf');
    }

    public function test_renaming_and_deleting_follow_the_role_rights_and_the_owner(): void
    {
        $this->signIn();
        $item = $this->item();
        $other = $this->item('LN');
        $this->upload('items', $item)->assertCreated();
        $rid = Attachment::sole()->rid;
        $this->putJson(route('items.attachments.update', [$other, $rid]), ['name' => 'x'])->assertNotFound();
        $this->deleteJson(route('items.attachments.destroy', [$other, $rid]))->assertNotFound();

        $this->signIn(canUpdate: false, canDelete: false);
        $this->get(route('items.attachments.index', $item))->assertOk()->assertDontSee('data-delete="', false)->assertDontSee('data-rename="', false);
        $this->putJson(route('items.attachments.update', [$item, $rid]), ['name' => 'x'])->assertForbidden();
        $this->deleteJson(route('items.attachments.destroy', [$item, $rid]))->assertForbidden();
        $this->assertDatabaseHas('attachmentmaster', ['rid' => $rid, 'namafile' => 'Kontrak 2026.pdf']);
    }

    public function test_a_file_over_20_mb_is_rejected(): void
    {
        $this->signIn();

        $this->postJson(route('items.attachments.upload', $this->item()), ['file' => UploadedFile::fake()->create('besar.mp4', 20 * 1024 + 1), 'name' => 'besar'])
            ->assertJsonValidationErrorFor('file');

        $this->assertDatabaseCount('attachmentmaster', 0);
    }

    public function test_a_folder_outside_the_project_keeps_the_full_path(): void
    {
        $this->assertSame('resources/a.pdf', Attachment::storedPath(base_path('resources/a.pdf')));
        $this->assertSame('D:/lampiran/attachmentmaster/a.pdf', Attachment::storedPath('D:\\lampiran\\attachmentmaster\\a.pdf'));
    }

    public function test_a_manufacturer_without_a_name_has_no_attachments(): void
    {
        $this->signIn();
        $nameless = Manufacturer::create(['namapabrik' => null, 'userid' => 'x']);

        $this->get(route('manufacturers.attachments.index', $nameless))->assertNotFound();
    }

    public function test_renaming_a_manufacturer_moves_its_attachments(): void
    {
        $this->signIn();
        $manufacturer = Manufacturer::create(['namapabrik' => 'LAMA', 'userid' => 'x']);
        $this->upload('manufacturers', $manufacturer)->assertCreated();

        $this->put(route('manufacturers.update', $manufacturer), ['namapabrik' => 'BARU', 'discontinue' => '0'])->assertSessionHasNoErrors();

        $attachment = Attachment::ownedBy($manufacturer->refresh())->sole();
        $this->assertStringEndsWith('/FormMasterPabrik/BARU/Kontrak 2026.pdf', $attachment->pathtofile);
        Storage::disk('attachment')->assertMissing('attachmentmaster/FormMasterPabrik/LAMA/Kontrak 2026.pdf');
        $this->get(route('manufacturers.attachments.show', [$manufacturer, $attachment->rid]))->assertOk();
        $this->assertSame(0, Attachment::ownedBy(Manufacturer::create(['namapabrik' => 'LAMA', 'userid' => 'x']))->count());
    }
}
