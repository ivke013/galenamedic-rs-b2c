@extends('layouts.app')

@section('page-title', 'Profil korisnika')

@section('content')
<div id="kt_content_container" class="container-xxl">
	<!--begin::Navbar-->
	<div class="card mb-5 mb-xl-10">
		<div class="card-body pt-9 pb-0">
			<!--begin::Details-->
			<div class="d-flex flex-wrap flex-sm-nowrap">
				<!--begin: Pic-->
				<div class="me-7 mb-4">
					<div class="symbol symbol-100px symbol-lg-160px symbol-fixed position-relative">
						<img src="{{ asset('admin-default/assets/media/avatars/300-1.jpg') }}" alt="avatar" />
						<div class="position-absolute translate-middle bottom-0 start-100 mb-6 bg-success rounded-circle border border-4 border-body h-20px w-20px"></div>
					</div>
				</div>
				<!--end::Pic-->
				<!--begin::Info-->
				<div class="flex-grow-1">
					<div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
						<div class="d-flex flex-column">
							<div class="d-flex align-items-center mb-2">
								<a href="#" class="text-gray-900 text-hover-primary fs-2 fw-bold me-1">{{ $user->name ?? 'Korisnik' }}</a>
								<a href="#"><i class="ki-duotone ki-verify fs-1 text-primary"><span class="path1"></span><span class="path2"></span></i></a>
							</div>
							<div class="d-flex flex-wrap fw-semibold fs-6 mb-4 pe-2">
								<a href="#" class="d-flex align-items-center text-gray-400 text-hover-primary me-5 mb-2">
									<i class="ki-duotone ki-profile-circle fs-4 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>{{ $user->getRoleNames()->isNotEmpty() ? $user->getRoleNames()->implode(', ') : '—' }}
								</a>
								<a href="#" class="d-flex align-items-center text-gray-400 text-hover-primary mb-2">
									<i class="ki-duotone ki-sms fs-4"><span class="path1"></span><span class="path2"></span></i>{{ $user->email ?? '—' }}
								</a>
							</div>
						</div>
						<div class="d-flex my-4">
							<a href="#" class="btn btn-sm btn-primary">Izmeni profil</a>
						</div>
					</div>
					<div class="d-flex flex-wrap flex-stack">
						<div class="d-flex flex-column flex-grow-1 pe-8">
							<div class="d-flex flex-wrap">
								<div class="border border-gray-300 border-dashed rounded min-w-125px py-3 px-4 me-6 mb-3">
									<div class="d-flex align-items-center">
										<i class="ki-duotone ki-arrow-up fs-3 text-success me-2"><span class="path1"></span><span class="path2"></span></i>
										<div class="fs-2 fw-bold">—</div>
									</div>
									<div class="fw-semibold fs-6 text-gray-400">Aktivnost</div>
								</div>
								<div class="border border-gray-300 border-dashed rounded min-w-125px py-3 px-4 me-6 mb-3">
									<div class="d-flex align-items-center">
										<i class="ki-duotone ki-profile-circle fs-3 text-primary me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
										<div class="fs-2 fw-bold">Profil</div>
									</div>
									<div class="fw-semibold fs-6 text-gray-400">Pregled</div>
								</div>
							</div>
						</div>
						<div class="d-flex align-items-center w-200px w-sm-300px flex-column mt-3">
							<div class="d-flex justify-content-between w-100 mt-auto mb-2">
								<span class="fw-semibold fs-6 text-gray-400">Complecija profila</span>
								<span class="fw-bold fs-6">50%</span>
							</div>
							<div class="h-5px mx-3 w-100 bg-light mb-3">
								<div class="bg-success rounded h-5px" role="progressbar" style="width: 50%;" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100"></div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!--end::Details-->
			<!--begin::Navs-->
			<ul class="nav nav-stretch nav-line-tabs nav-line-tabs-2x border-transparent fs-5 fw-bold">
				<li class="nav-item mt-2">
					<a class="nav-link text-active-primary ms-0 me-10 py-5 active" href="#">Pregled</a>
				</li>
				<li class="nav-item mt-2">
					<a class="nav-link text-active-primary ms-0 me-10 py-5" href="#">Podešavanja</a>
				</li>
				<li class="nav-item mt-2">
					<a class="nav-link text-active-primary ms-0 me-10 py-5" href="#">Bezbednost</a>
				</li>
			</ul>
		</div>
	</div>
	<!--end::Navbar-->
	<!--begin::Profile Details-->
	<div class="card mb-5 mb-xl-10" id="kt_profile_details_view">
		<div class="card-header cursor-pointer">
			<div class="card-title m-0">
				<h3 class="fw-bold m-0">Detalji profila</h3>
			</div>
			<a href="#" class="btn btn-sm btn-primary align-self-center">Izmeni profil</a>
		</div>
		<div class="card-body p-9">
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">Ime i prezime</label>
				<div class="col-lg-8">
					<span class="fw-bold fs-6 text-gray-800">{{ $user->name ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">Email</label>
				<div class="col-lg-8">
					<span class="fw-bold fs-6 text-gray-800">{{ $user->email ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">Kontakt telefon</label>
				<div class="col-lg-8 d-flex align-items-center">
					<span class="fw-bold fs-6 text-gray-800 me-2">—</span>
				</div>
			</div>
			<div class="row mb-10">
				<label class="col-lg-4 fw-semibold text-muted">Država</label>
				<div class="col-lg-8">
					<span class="fw-bold fs-6 text-gray-800">—</span>
				</div>
			</div>
		</div>
	</div>
	<!--end::Profile Details-->
</div>
@endsection
