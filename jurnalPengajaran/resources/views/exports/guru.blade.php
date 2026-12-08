<table>
    <thead>
        <tr>
            <th>kode_guru</th>
            <th>nik</th>
            <th>nama_guru</th>
            <th>no_hp</th>
            <th>password</th>
            <th>role</th>
        </tr>
    </thead>
    <tbody>
        @foreach($dataGuru as $g)
            <tr>
                <td>{{ $g->kode_guru }}</td>
                <!-- Beri tanda petik satu agar dibaca teks (NIK panjang) -->
                <td>'{{ $g->nik ?? $g->nip }}</td>
                <td>{{ $g->nama_guru }}</td>
                <td>'{{ $g->no_hp }}</td> <!-- Tanda petik untuk No HP -->
                <td></td> <!-- Kosongkan password agar tidak terekspos -->
                <td>{{ $g->role }}</td>
            </tr>
        @endforeach
    </tbody>
</table>