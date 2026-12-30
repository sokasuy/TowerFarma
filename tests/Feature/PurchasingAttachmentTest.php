<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Item;
use App\Models\Purchasing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchasingAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('attachment');
    }

    private function signIn(): void
    {
        foreach (['FormPembelian', 'FormMasterItem'] as $form) {
            DB::table('msroleright')->updateOrInsert(['role' => 'admin', 'formname' => $form], ['melihat' => true, 'memperbaharui' => true, 'menghapus' => true]);
        }

        $this->actingAs(User::factory()->admin()->create(['name' => 'Sari']));
    }

    private function purchasing(bool $cancelled = false): Purchasing
    {
        return Purchasing::create([
            'nofaktur' => 'INV/001', 'tglfaktur' => '2026-12-01', 'nominalfaktur' => 0, 'kodesupplier' => 'DX',
            'kodecabang' => 'PST', 'kodegudang' => 'G1', 'noakun' => '2101', 'potongan' => 0, 'cancel' => $cancelled, 'userid' => 'x',
        ])->refresh();
    }

    public function test_a_purchase_attachment_is_stored_in_attachmentdokumen_and_can_be_viewed_renamed_and_deleted(): void
    {
        $this->signIn();
        $purchasing = $this->purchasing();

        $this->postJson(route('purchasings.attachments.upload', $purchasing), ['file' => UploadedFile::fake()->create('scan.pdf', 5), 'name' => 'Faktur'])->assertCreated();

        $attachment = Attachment::ownedBy($purchasing)->sole();
        $folder = 'attachmentdokumen/FormPembelian/'.basename(Attachment::directoryFor($purchasing));
        $this->assertSame(
            ['PEMBELIAN', 'INV/001', 'FormPembelian', 'Faktur.pdf', 'Sari'],
            [$attachment->jenisdokumen, $attachment->nodokumen, $attachment->groupdata, $attachment->namafile, $attachment->userid],
        );
        $this->assertStringEndsWith("{$folder}/Faktur.pdf", $attachment->pathtofile);
        $this->assertDatabaseCount('attachmentmaster', 0);
        $this->get(route('purchasings.attachments.index', $purchasing))->assertOk()->assertSee('Faktur.pdf');
        $this->get(route('purchasings.attachments.show', [$purchasing, $attachment->rid]))->assertOk();

        $this->putJson(route('purchasings.attachments.update', [$purchasing, $attachment->rid]), ['name' => 'Final'])->assertOk();
        Storage::disk('attachment')->assertExists("{$folder}/Final.pdf");

        $this->deleteJson(route('purchasings.attachments.destroy', [$purchasing, $attachment->rid]))->assertOk();
        Storage::disk('attachment')->assertMissing("{$folder}/Final.pdf");
        $this->assertDatabaseCount('attachmentdokumen', 0);
    }

    public function test_the_same_rid_in_the_other_table_is_not_reachable(): void
    {
        $this->signIn();
        $purchasing = $this->purchasing();
        $item = Item::create(['kodeitem' => 'PRCTML', 'namaitem' => 'X', 'kodetipe' => 'x', 'kodekategori' => 'x', 'kodejenis' => 'x', 'userid' => 'x']);
        Attachment::createFor($item, ['pathtofile' => 'a/attachmentmaster/x.txt', 'namafile' => 'x.txt', 'userid' => 'x']);
        $rid = Attachment::sole()->rid;

        $this->get(route('purchasings.attachments.show', [$purchasing, $rid]))->assertNotFound();
        $this->deleteJson(route('purchasings.attachments.destroy', [$purchasing, $rid]))->assertNotFound();
        $this->assertDatabaseCount('attachmentmaster', 1);
    }

    public function test_a_paid_invoice_only_accepts_new_attachments(): void
    {
        $this->signIn();
        $purchasing = $this->purchasing();
        $upload = fn (string $name) => $this->postJson(route('purchasings.attachments.upload', $purchasing), ['file' => UploadedFile::fake()->create('a.pdf', 5), 'name' => $name]);
        $upload('Lama')->assertCreated();
        $rid = Attachment::ownedBy($purchasing)->sole()->rid;
        DB::table('trhutang')->insert(['nofaktur' => 'INV/001', 'tglfaktur' => '2026-12-01', 'nominalfaktur' => 100, 'nominalbayar' => 1, 'userid' => 'x']);

        $this->deleteJson(route('purchasings.attachments.destroy', [$purchasing, $rid]))->assertJsonValidationErrorFor('attachment');
        $this->putJson(route('purchasings.attachments.update', [$purchasing, $rid]), ['name' => 'Baru'])->assertJsonValidationErrorFor('attachment');
        $upload('Bukti bayar')->assertCreated();

        $this->assertDatabaseHas('attachmentdokumen', ['rid' => $rid, 'namafile' => 'Lama.pdf']);
        $this->get(route('purchasings.attachments.index', $purchasing))->assertOk()
            ->assertSee('Tambah lampiran')->assertDontSee('data-delete="', false)->assertDontSee('data-rename="', false);
    }

    public function test_attachments_need_the_purchasing_right_and_stay_reachable_on_a_cancelled_invoice(): void
    {
        $purchasing = $this->purchasing(cancelled: true);

        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->get(route('purchasings.attachments.index', $purchasing))->assertForbidden();

        $this->signIn();
        $this->get(route('purchasings.index'))->assertSee(route('purchasings.attachments.index', $purchasing));
        $this->get(route('purchasings.edit', $purchasing))->assertOk()->assertSee(route('purchasings.attachments.index', $purchasing));
    }
}
