@extends('layouts.app', ['title' => 'Role'])

@section('body')
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr><th>Nama role</th><th>Dibuat oleh</th><th>Dibuat pada</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td>{{ $role->rolename }}</td>
                                    <td>{{ $role->superid ?? '-' }}</td>
                                    <td>{{ $role->created_at ? substr($role->created_at, 0, 16) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @can('FormMasterRole', 'menambah')
        <div class="col-lg-4">
            <div class="card card-primary card-outline mb-4">
                <div class="card-header"><h3 class="card-title">Tambah role</h3></div>
                <form action="{{ route('roles.store') }}" method="post" class="card-body">
                    @csrf
                    <x-field name="rolename" label="Nama role" maxlength="100" required />
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>
        @endcan
    </div>
@endsection
