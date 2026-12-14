@include('errors.layout', [
    'code' => '403',
    'title' => 'Akses Ditolak',
    'message' => $exception?->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.',
])
