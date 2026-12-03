<x-admin-layout
    title="Edit Kategori"
    heading="Edit Kategori: {{ $category->name }}"
    subheading="Perbarui nama, ikon, palet warna, urutan, atau status aktif kategori"
>
    @include('admin.categories._form', ['category' => $category])
</x-admin-layout>
