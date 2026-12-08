<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentAccountRequest;
use App\Models\PaymentAccount;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentAccountController extends Controller
{
    public function __construct(
        protected QrisService $qrisService
    ) {}

    public function index(): View
    {
        $accounts = PaymentAccount::query()
            ->withCount('payments')
            ->orderBy('type')
            ->ordered()
            ->get();

        $activeQris = PaymentAccount::activeQris();
        $qrisPreviewPayload = $activeQris
            ? ($activeQris->qris_payload ?: $this->qrisService->buildStaticPayload($activeQris))
            : null;

        return view('admin.payment-accounts.index', compact('accounts', 'activeQris', 'qrisPreviewPayload'));
    }

    public function create(): View
    {
        return view('admin.payment-accounts.create', [
            'account' => new PaymentAccount(['type' => PaymentAccount::TYPE_BANK, 'is_active' => true, 'sort_order' => 0]),
            'previewPayload' => null,
        ]);
    }

    public function store(PaymentAccountRequest $request): RedirectResponse
    {
        $account = DB::transaction(function () use ($request) {
            $account = PaymentAccount::create($this->cleanData($request->validated()));
            $this->keepSingleActiveQris($account);

            return $account;
        });

        return redirect()->route('admin.rekening.index')
            ->with('success', "{$account->provider_name} berhasil ditambahkan ke daftar pembayaran.");
    }

    public function edit(PaymentAccount $rekening): View
    {
        return view('admin.payment-accounts.edit', [
            'account' => $rekening,
            'previewPayload' => $rekening->isQris()
                ? ($rekening->qris_payload ?: $this->qrisService->buildStaticPayload($rekening))
                : null,
        ]);
    }

    public function update(PaymentAccountRequest $request, PaymentAccount $rekening): RedirectResponse
    {
        DB::transaction(function () use ($request, $rekening) {
            $data = $this->cleanData($request->validated());
            // Jenis tidak boleh diubah setelah dibuat agar riwayat transaksi tetap konsisten.
            unset($data['type']);

            $rekening->update($data);
            $this->keepSingleActiveQris($rekening);
        });

        return redirect()->route('admin.rekening.index')
            ->with('success', "{$rekening->provider_name} berhasil diperbarui.");
    }

    public function toggle(PaymentAccount $rekening): RedirectResponse
    {
        DB::transaction(function () use ($rekening) {
            $rekening->update(['is_active' => ! $rekening->is_active]);
            $this->keepSingleActiveQris($rekening);
        });

        $state = $rekening->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "{$rekening->provider_name} berhasil {$state}.");
    }

    public function destroy(PaymentAccount $rekening): RedirectResponse
    {
        if ($rekening->payments()->exists()) {
            return back()->withErrors([
                'rekening' => 'Data ini sudah dipakai pada transaksi pembayaran sehingga tidak dapat dihapus. Nonaktifkan saja agar tidak tampil ke penumpang.',
            ]);
        }

        $rekening->delete();

        return redirect()->route('admin.rekening.index')
            ->with('success', 'Data pembayaran berhasil dihapus.');
    }

    /** Bersihkan field yang tidak relevan dengan jenisnya. */
    protected function cleanData(array $data): array
    {
        if (($data['type'] ?? null) === PaymentAccount::TYPE_BANK) {
            $data['merchant_city'] = null;
            $data['qris_payload'] = null;
        }

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /** Hanya satu QRIS yang boleh aktif: bila yang ini aktif, nonaktifkan QRIS lainnya. */
    protected function keepSingleActiveQris(PaymentAccount $account): void
    {
        if ($account->isQris() && $account->is_active) {
            PaymentAccount::query()
                ->qris()
                ->where('id', '!=', $account->id)
                ->update(['is_active' => false]);
        }
    }
}