<?php

defined('DS') or exit('No direct access.');

class Admin_Invitation_Controller extends Controller
{
    public $restful = true;

    public function get_index()
    {
        return $this->render_page($this->active_wedding(), Session::get('invitation_issues', []));
    }

    public function post_import()
    {
        $wedding = $this->active_wedding();
        if (! $wedding) {
            return $this->render_page($wedding, [], 'Aktifkan undangan sebelum mengunggah daftar tamu.', 422);
        }

        $file = Input::file('guest_list');
        $validation = Validator::make(['guest_list' => $file], ['guest_list' => 'required|file|max:2048']);
        if ($validation->fails() || $file['error'] !== UPLOAD_ERR_OK) {
            return $this->render_page($wedding, [], 'Pilih file Excel (.xlsx) dengan ukuran maksimal 2 MB.', 422);
        }

        $mime = new finfo(FILEINFO_MIME_TYPE);
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx'
            || ! in_array($mime->file($file['tmp_name']), ['application/zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)) {
            return $this->render_page($wedding, [], 'Format file harus Excel (.xlsx).', 422);
        }

        try {
            list($guests, $issues) = Wedding_Guest_List::read($file['tmp_name']);
        } catch (InvalidArgumentException $e) {
            return $this->render_page($wedding, [], $e->getMessage(), 422);
        }

        if (! $guests) {
            return $this->render_page($wedding, $issues, 'File ini tidak memiliki penerima yang valid.', 422);
        }

        foreach ($guests as $index => $guest) {
            $guests[$index]['wedding_id'] = $wedding->id;
        }

        DB::connection()->transaction(function ($connection) use ($wedding, $guests) {
            $connection->table('weddings')->where('id', '=', $wedding->id)->lock_for_update()->first(['id']);
            foreach (array_chunk($guests, 100) as $batch) {
                // Updating a key field keeps the saved delivery status on reimport.
                $connection->table('wedding_invitation_guests')
                    ->upsert($batch, ['wedding_id', 'name', 'phone'], ['phone']);
            }
        });

        return Redirect::to('admin/invitations', 303)
            ->with('admin_status', 'Daftar penerima diperbarui.')
            ->with('invitation_issues', $issues);
    }

    public function post_status($id)
    {
        $status = Input::get('status');
        $validation = Validator::make(['status' => $status], ['status' => 'required|in:sent,pending']);
        if ($validation->fails()) {
            return Response::error(422);
        }

        $wedding = $this->active_wedding();
        if (! $wedding) {
            return Response::error(404);
        }

        $guest = $this->guest_query($wedding)->where('id', '=', $id);
        $sent = $status === 'sent';
        if (! $guest->update(['is_sent' => (int) $sent]) && ! $guest->exists()) {
            return Response::error(404);
        }

        $query = http_build_query(['filter' => $this->status_filter(), 'page' => $this->requested_page()]);
        return Redirect::to('admin/invitations?'.$query, 303)
            ->with('admin_status', $sent ? 'Undangan ditandai terkirim.' : 'Status dikembalikan ke belum terkirim.');
    }

    protected function active_wedding()
    {
        return Wedding::where('is_active', '=', 1)->order_by('id')->first();
    }

    protected function guest_query($wedding)
    {
        return DB::table('wedding_invitation_guests')->where('wedding_id', '=', $wedding->id);
    }

    protected function status_filter()
    {
        $filter = Input::query('filter');
        return in_array($filter, ['sent', 'pending'], true) ? $filter : 'all';
    }

    protected function requested_page()
    {
        return max(1, (int) filter_var(Input::query('page'), FILTER_VALIDATE_INT));
    }

    protected function render_page($wedding, array $issues = [], $error = null, $status = 200)
    {
        $guests = [];
        $counts = ['all' => 0, 'pending' => 0, 'sent' => 0];
        $filter = $this->status_filter();
        $page = $last_page = 1;

        if ($wedding) {
            $query = $this->guest_query($wedding);
            $totals = $query->copy()->group_by('is_sent')->get(['is_sent', DB::raw('COUNT(*) AS total')]);
            foreach ($totals as $total) {
                $counts[$total->is_sent ? 'sent' : 'pending'] = (int) $total->total;
                $counts['all'] += (int) $total->total;
            }

            if ($filter !== 'all') {
                $query->where('is_sent', '=', (int) ($filter === 'sent'));
            }

            $per_page = 25;
            $last_page = max(1, (int) ceil($counts[$filter] / $per_page));
            $page = min($last_page, $this->requested_page());
            $guests = $query->order_by('id')->skip(($page - 1) * $per_page)->take($per_page)->get()->all();
            $couple = $wedding->bride_name.' dan '.$wedding->groom_name;
            foreach ($guests as $guest) {
                $invitation_url = url('/').'?to='.rawurlencode($guest->name);
                $message = "Yth. {$guest->name},\n\nKami mengundang Anda untuk menghadiri pernikahan {$couple}.\n\nDetail acara dan konfirmasi kehadiran dapat dilihat melalui tautan berikut:\n{$invitation_url}\n\nTerima kasih.";
                $guest->whatsapp_url = 'https://wa.me/'.$guest->phone.'?text='.rawurlencode($message);
            }
        }

        $data = compact('wedding', 'guests', 'issues', 'error', 'filter', 'counts', 'page', 'last_page');
        return Response::view('admin::invitations.index', $data, $status, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
