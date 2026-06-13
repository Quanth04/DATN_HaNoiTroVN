<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;

use App\Http\Controllers\Admin\HomeController as AdminHome;
use App\Http\Controllers\Admin\ProvincesController as AdminProvince;
use App\Http\Controllers\Admin\WardController as AdminWard;
use App\Http\Controllers\Admin\LocationController as AdminLocation;
use App\Http\Controllers\Admin\UserController as AdminUser;
use App\Http\Controllers\Admin\CategoryController as AdminCategory;
use App\Http\Controllers\Admin\AmenityController as AdminAmenity;
use App\Http\Controllers\Admin\PostController as AdminPost;
use App\Http\Controllers\Admin\PostModerationController as AdminPostModeration;
use App\Http\Controllers\Admin\MembershipController as AdminMembership;
use App\Http\Controllers\Admin\MembershipPackageController as AdminMembershipPackage;
use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLog;
use App\Http\Controllers\Admin\UserMembershipController as AdminUserMembership;
use App\Http\Controllers\Admin\SystemWalletNotificationController as AdminSystemWalletNotification;
use App\Http\Controllers\Admin\WalletTransactionController as AdminWalletTransaction;
use App\Http\Controllers\Admin\AdminNotificationController as AdminNotification;
use App\Http\Controllers\Admin\LandlordApprovalController as AdminLandlordApproval;
use App\Http\Controllers\Admin\BackupController as AdminBackup;
use App\Http\Controllers\Frontend\PostReportController as FrontendPostReport;
use App\Http\Controllers\Admin\PostReportController as AdminPostReport;

use App\Http\Controllers\User\PostController as UserPost;
use App\Http\Controllers\User\HomeController as UserHome;
use App\Http\Controllers\User\WalletController as UserWallet;
use App\Http\Controllers\User\NotificationController as UserNotification;
use App\Http\Controllers\User\UserMembershipController as UserMembership;
use App\Http\Controllers\User\SavedPostController as UserSavePost;
use App\Http\Controllers\User\AdvertisingStoreController as UserAdvertisingStore;
use App\Http\Controllers\User\RentalDashboardController as UserRentalDashboard;
use App\Http\Controllers\User\RentalPropertyController as UserRentalProperty;
use App\Http\Controllers\User\RentalUnitController as UserRentalUnit;
use App\Http\Controllers\User\TenantController as UserTenant;
use App\Http\Controllers\User\ContractController as UserContract;
use App\Http\Controllers\User\InvoiceController as UserInvoice;

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Frontend\HomeController as FrontendHome;
use App\Http\Controllers\Frontend\MembershipController as FrontendMembership;
use App\Http\Controllers\Frontend\ContactController as FrontendContact;
use App\Http\Controllers\Frontend\NewController as FrontendNew;

use App\Http\Controllers\VerifyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Webhook\BankTransferWebhookController;



use App\Http\Controllers\Api\LocationController;

Auth::routes(['reset' => false]);

// --- CUSTOM FORGOT PASSWORD OTP ROUTES ---
Route::get('password/reset', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'sendOtp'])->name('password.email');
Route::get('password/otp', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'showOtpForm'])->name('password.otp.show');
Route::post('password/otp', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'verifyOtp'])->name('password.otp.verify');
Route::get('password/new', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'showResetForm'])->name('password.reset.show');
Route::post('password/new', [\App\Http\Controllers\Auth\ForgotPasswordOtpController::class, 'updatePassword'])->name('password.update');
// -----------------------------------------



//nhÃ³m user admin
Route::prefix('admin')->middleware(['auth', 'role:admin'])->name('admin.')->group(function () {
    Route::get('/', [AdminDashboard::class, 'index'])->name('home');

    //tá»‰nh thÃ nh phá»‘
    Route::get('/tinh-thanh-pho', [AdminProvince::class, 'index'])->name('province');
    Route::get('/tinh-thanh-pho/them', [AdminProvince::class, 'create'])->name('province.create');
    Route::post('/tinh-thanh-pho/them', [AdminProvince::class, 'store'])->name('province.store');
    Route::get('/tinh-thanh-pho/sua/{id}-{slug}', [AdminProvince::class, 'edit'])->name('province.edit');
    Route::put('/tinh-thanh-pho/sua/{id}-{slug}', [AdminProvince::class, 'update'])->name('province.update');
    Route::delete('/tinh-thanh-pho/xoa/{id}', [AdminProvince::class, 'destroy'])->name('province.destroy');

    //tá»‰nh thÃ nh phá»‘
    Route::get('/phuong-xa', [AdminWard::class, 'index'])->name('ward');
    Route::get('/dia-diem', [AdminLocation::class, 'index'])->name('location');

    //user
    Route::get('/nguoi-dung', [AdminUser::class, 'index'])->name('user');
    Route::get('/nguoi-dung/khoa', [AdminUser::class, 'indexLock'])->name('user.lock');
    //vÃ­ há»‡ thá»‘ng
    Route::get('/vi-he-thong', [AdminUser::class, 'systemWallet'])->name('system-wallet');

    Route::get('/nguoi-dung/dang-ky', [AdminUser::class, 'create'])->name('user.create');
    Route::post('/nguoi-dung/dang-ky', [AdminUser::class, 'store'])->name('user.store');
    Route::get('/nguoi-dung/sua/{id}-{slug}', [AdminUser::class, 'edit'])->name('user.edit');
    Route::put('/nguoi-dung/sua/{id}-{slug}', [AdminUser::class, 'update'])->name('user.update');
    Route::get('/nguoi-dung/chi-tiet/{id}-{slug}', [AdminUser::class, 'show'])->name('user.show');
    Route::delete('/nguoi-dung/xoa/{id}-{slug}', [AdminUser::class, 'destroy'])->name('user.destroy');

    //category
    Route::get('/danh-muc', [AdminCategory::class, 'index'])->name('category');
    Route::get('/danh-muc/them', [AdminCategory::class, 'create'])->name('category.create');
    Route::post('/danh-muc/them', [AdminCategory::class, 'store'])->name('category.store');
    Route::get('/danh-muc/sua/{id}-{slug}', [AdminCategory::class, 'edit'])->name('category.edit');
    Route::put('/danh-muc/sua/{id}-{slug}', [AdminCategory::class, 'update'])->name('category.update');
    Route::delete('/danh-muc/xoa/{id}-{slug}', [AdminCategory::class, 'destroy'])->name('category.destroy');

    //amenity
    Route::get('/tien-ich', [AdminAmenity::class, 'index'])->name('amenity');
    Route::get('/tien-ich/them', [AdminAmenity::class, 'create'])->name('amenity.create');
    Route::post('/tien-ich/them', [AdminAmenity::class, 'store'])->name('amenity.store');
    Route::get('/tien-ich/sua/{id}-{slug}', [AdminAmenity::class, 'edit'])->name('amenity.edit');
    Route::put('/tien-ich/sua/{id}-{slug}', [AdminAmenity::class, 'update'])->name('amenity.update');
    Route::delete('/tien-ich/xoa/{id}-{slug}', [AdminAmenity::class, 'destroy'])->name('amenity.destroy');

    //post
    Route::get('/bai-viet', [AdminPost::class, 'index'])->name('post');
    Route::get('/bai-viet/dang-tin', [AdminPost::class, 'create'])->name('post.create');
    Route::post('/bai-viet/dang-tin', [AdminPost::class, 'store'])->name('post.store');
    Route::get('/bai-viet/dang-tin/cho-duyet', [AdminPost::class, 'indexPending'])->name('post.pending');
    Route::get('/bai-viet/dang-tin/da-duyet', [AdminPost::class, 'indexApproved'])->name('post.approved');
    Route::get('/bai-viet/dang-tin/tu-choi', [AdminPost::class, 'indexRejected'])->name('post.rejected');
    Route::put('/bai-viet/an/{id}', [AdminPost::class, 'hide'])->name('post.hide');
    Route::put('/bai-viet/hien/{id}', [AdminPost::class, 'showPost'])->name('post.show-post');
    Route::delete('/bai-viet/xoa/{id}', [AdminPost::class, 'destroy'])->name('post.destroy');
    //(viáº¿t thÃªm sá»­a xÃ³a bÃ i)
    Route::get('/bai-viet/chi-tiet/{id}', [AdminPost::class, 'show'])->name('post.show');
    Route::put('/bai-viet/duyet/{id}-{slug}', [AdminPost::class, 'approved'])->name('post.admin.approved');
    Route::post('/bai-viet/tu-choi/{id}-{slug}', [AdminPostModeration::class, 'reject'])->name('post.reject');
    //import/exportExcel
    Route::post('/bai-viet/nhap-excel/', [AdminPost::class, 'importExcel'])->name('post.import');

    //membership
    Route::get('/dich-vu', [AdminMembership::class, 'index'])->name('membership');
    Route::get('/dich-vu/them', [AdminMembership::class, 'create'])->name('membership.create');
    Route::post('/dich-vu/them', [AdminMembership::class, 'store'])->name('membership.store');
    Route::get('/dich-vu/sua/{id}-{slug}', [AdminMembership::class, 'edit'])->name('membership.edit');
    Route::put('/dich-vu/sua/{id}-{slug}', [AdminMembership::class, 'update'])->name('membership.update');
    Route::get('/dich-vu/chi-tiet/{id}-{slug}', [AdminMembership::class, 'show'])->name('membership.show');
    Route::get('/dich-vu/demo', [AdminMembership::class, 'demo'])->name('membership.demo');
    Route::delete('/dich-vu/xoa/{id}', [AdminMembership::class, 'destroy'])->name('membership.destroy');

    //membership package
    Route::get('/goi-dich-vu-goi', [AdminMembershipPackage::class, 'create'])->name('membership_package.create');
    Route::post('/goi-dich-vu-goi', [AdminMembershipPackage::class, 'store'])->name('membership_package.store');
    Route::get('/goi-dich-vu-goi/sua/{id}', [AdminMembershipPackage::class, 'edit'])->name('membership_package.edit');
    Route::put('/goi-dich-vu-goi/cap-nhat/{id}', [AdminMembershipPackage::class, 'update'])->name('membership_package.update');

    //user membership
    Route::get('/goi-dich-vu-nguoi-dung', [AdminUserMembership::class, 'index'])->name('user_membership');

    //Duyá»‡t Landlord
    // Route::get('/nguoi-dung/duyet-landlord/', [AdminLandlordApproval::class, 'index'])
    //     ->name('approve_landlord.index');
    // Route::get('/nguoi-dung/da-duyet-landlord/', [AdminLandlordApproval::class, 'indexApproved'])
    //     ->name('approve_landlord.index-approved');

    // Route::post('/nguoi-dung/duyet-landlord/{id}', [AdminLandlordApproval::class, 'approveLandlord'])
    //     ->name('approve_landlord');

    // Route::post('/nguoi-dung/go-landlord/{id}', [AdminLandlordApproval::class, 'revokeLandlord'])
    //     ->name('user.revoke_landlord');
    Route::put('/nguoi-dung/khoa/{id}', [AdminLandlordApproval::class, 'lock'])
        ->name('lock');

    Route::put('/nguoi-dung/mo-khoa/{id}', [AdminLandlordApproval::class, 'unlock'])
        ->name('unlock');


    //duyet náº¡p 
    Route::get('/duyet-nap', [AdminSystemWalletNotification::class, 'index'])->name('wallet_notifications.index');
    Route::get('/duyet-nap/{notification}', [AdminSystemWalletNotification::class, 'show'])->name('wallet_notifications.show');
    Route::post('/duyet-nap/{notification}/duyet', [AdminSystemWalletNotification::class, 'approve'])->name('wallet_notifications.approve');
    Route::post('/duyet-nap/{notification}/tu-choi', [AdminSystemWalletNotification::class, 'reject'])->name('wallet_notifications.reject');

    Route::get('/giao-dich-nap-tien', [AdminWalletTransaction::class, 'index'])->name('wallet-transactions.index');
    Route::post('/giao-dich-nap-tien/{transaction}/xac-nhan', [AdminWalletTransaction::class, 'confirm'])->name('wallet-transactions.confirm');
    Route::post('/giao-dich-nap-tien/{transaction}/tu-choi', [AdminWalletTransaction::class, 'reject'])->name('wallet-transactions.reject');

    //notification
    Route::get('/thong-bao', [AdminNotification::class, 'index'])->name('notifications.index');
    Route::get('/thong-bao/{id}/doc', [AdminNotification::class, 'read'])->name('notifications.read');
    Route::post('/thong-bao/doc-tat-ca', [AdminNotification::class, 'readAll'])->name('notifications.read_all');


    //log hÃ nh vi
    Route::get('/nhat-ky-hoat-dong', [AdminActivityLog::class, 'index'])
        ->name('activity_log.index');

    //backup

    Route::get('/sao-luu', [AdminBackup::class, 'index'])
        ->name('backup.index');
    Route::post('/sao-luu/chay', [AdminBackup::class, 'run'])
        ->name('backup.run');
    Route::post('/sao-luu/don-dep', [AdminBackup::class, 'clean'])
        ->name('backup.clean');
    Route::get('/sao-luu/tai-xuong/{file}', [AdminBackup::class, 'download'])
        ->name('backup.download');


    //tá»‘ cÃ¡o
    Route::get('/to-cao-bai-viet', [AdminPostReport::class, 'index'])->name('post_reports.index');
    Route::get('/to-cao-bai-viet/{id}', [AdminPostReport::class, 'show'])->name('post_reports.show');
    Route::post('/to-cao-bai-viet/{id}/xac-nhan', [AdminPostReport::class, 'resolve'])->name('post_reports.resolve');
    Route::post('/to-cao-bai-viet/{id}/tu-choi', [AdminPostReport::class, 'reject'])->name('post_reports.reject');



    // Láº¥y danh sÃ¡ch location (AJAX)
    Route::get('/provinces', [LocationController::class, 'getProvinces']);
    Route::get('districts/{province}', [LocationController::class, 'districts']);
    Route::get('wards/{district}', [LocationController::class, 'wards']);


});


//nhÃ³m user landlord 
Route::prefix('user')->middleware(['auth', 'check.user',])->name('user.')->group(function () {

    Route::get('provinces', [LocationController::class, 'provinces']);
    Route::get('districts/{province}', [LocationController::class, 'districts']);
    Route::get('wards/{district}', [LocationController::class, 'wards']);


    // post
    Route::get('/tin-dang', [UserPost::class, 'index'])->name('post.index');
    Route::get('/dang-tin', [UserPost::class, 'create'])->name('post.create');
    Route::post('/dang-tin', [UserPost::class, 'store'])->name('post.store');
    Route::get('/dang-tin/sua/{id}-{slug}', [UserPost::class, 'edit'])->name('post.edit');
    Route::put('/dang-tin/sua/{id}-{slug}', [UserPost::class, 'update'])->name('post.update');
    Route::post('/day-tin/{id}-{slug}', [UserPost::class, 'pushPost'])->name('post.push-post');
    Route::get('/dang-lai-tin/{id}-{slug}', [UserPost::class, 'repost'])->name('post.repost');
    Route::put('/dang-lai-tin/{id}-{slug}', [UserPost::class, 'repostStore'])->name('post.repost-store');
    Route::put('/an-tin/{id}', [UserPost::class, 'hidePost'])->name('post.hide');
    Route::put('/hien-tin/{id}', [UserPost::class, 'showPost'])->name('post.show-owner');
    // Profile
    // Route::get('/ho-so', [UserHome::class, 'index'])->name('profile.index');
    // Route::put('/ho-so/cap-nhat', [UserHome::class, 'updateProfile'])->name('profile.update');
    // Route::put('/ho-so/doi-mat-khau', [UserHome::class, 'updatePassword'])->name('profile.password');
    // Route::delete('/ho-so/xoa', [UserHome::class, 'destroy'])->name('profile.delete');

    //Giá»›i thiá»‡u báº¡n bÃ¨
    Route::get('/gioi-thieu', [UserHome::class, 'referredBy'])->name('referred.index');
    Route::get('/hang-thanh-vien', [UserHome::class, 'rank'])->name('rank.index');



    Route::get('/vi-tien', [UserWallet::class, 'index'])->name('wallet.index');
    // Route::get('/nap-tien', [UserWallet::class, 'createDeposit'])->name('wallet.deposit.create');
    Route::post('/nap-tien', [UserWallet::class, 'storeDeposit'])->name('wallet.deposit.store');
    Route::get('/nap-tien/checkout/{transactionCode}', [UserWallet::class, 'checkout'])->name('wallet.deposit.checkout');
    Route::get('/nap-tien/checkout/{transactionCode}/qr', [UserWallet::class, 'downloadQr'])->name('wallet.deposit.qr-download');

    Route::get('/ngan-hang-gia-lap/{transaction}', [UserWallet::class, 'fakeBank'])
        ->name('wallet.fake.bank');

    Route::post('/ngan-hang-gia-lap/{transaction}/xac-nhan', [UserWallet::class, 'confirmTransfer'])
        ->name('wallet.fake.confirm');

    Route::post('/ngan-hang-gia-lap/{transaction}/huy', [UserWallet::class, 'cancelDeposit'])
        ->name('wallet.fake.cancel');

    Route::get('/lich-su-nap-tien', [UserWallet::class, 'depositHistory'])->name('wallet.deposit-history');
    Route::get('/lich-su-thanh-toan', [UserWallet::class, 'paymentHistory'])->name('wallet.payment-history');

    Route::get('/cua-hang', [UserAdvertisingStore::class, 'index'])->name('advertising-store.index');
    Route::post('/cua-hang/goi/{package}/mua', [UserAdvertisingStore::class, 'purchase'])->name('advertising-store.purchase');
    Route::post('/cua-hang/ap-dung-hot', [UserAdvertisingStore::class, 'applyHotCredit'])->name('advertising-store.apply-hot');

    Route::get('/quan-ly-tro', [UserRentalDashboard::class, 'index'])->name('rental.dashboard');

    Route::resource('nha-tro', UserRentalProperty::class)
        ->except(['show'])
        ->parameters(['nha-tro' => 'rentalProperty'])
        ->names('rental-properties');
    Route::resource('phong-tro-quan-ly', UserRentalUnit::class)
        ->except(['show'])
        ->parameters(['phong-tro-quan-ly' => 'rentalUnit'])
        ->names('rental-units');
    Route::resource('khach-thue', UserTenant::class)
        ->except(['show'])
        ->parameters(['khach-thue' => 'tenant'])
        ->names('tenants');
    Route::get('/hop-dong-cua-toi', [UserContract::class, 'mine'])->name('contracts.mine');
    Route::post('/hop-dong/{contract}/gui-xac-nhan', [UserContract::class, 'sendForConfirmation'])->name('contracts.send-confirmation');
    Route::post('/hop-dong/{contract}/dong-y', [UserContract::class, 'accept'])->name('contracts.accept');
    Route::post('/hop-dong/{contract}/tu-choi', [UserContract::class, 'reject'])->name('contracts.reject');
    Route::post('/hop-dong/{contract}/huy', [UserContract::class, 'cancel'])->name('contracts.cancel');
    Route::post('/hop-dong/{contract}/thanh-ly', [UserContract::class, 'liquidate'])->name('contracts.liquidate');
    Route::get('/hop-dong/{contract}/in', [UserContract::class, 'print'])->name('contracts.print');
    Route::get('/hop-dong/{contract}/phu-luc-gia-han/in', [UserContract::class, 'printRenewalAppendix'])->name('contracts.renewal.print');
    Route::get('/hop-dong/{contract}/bien-ban-thanh-ly/in', [UserContract::class, 'printLiquidationMinutes'])->name('contracts.liquidation.print');
    Route::get('/hop-dong/{contract}/pdf', [UserContract::class, 'downloadPdf'])->name('contracts.pdf');
    Route::resource('hop-dong', UserContract::class)
        ->parameters(['hop-dong' => 'contract'])
        ->names('contracts');
    Route::post('/hop-dong/{contract}/ket-thuc', [UserContract::class, 'end'])->name('contracts.end');
    Route::get('/hop-dong/{contract}/gia-han', [UserContract::class, 'createRenewal'])->name('contracts.renew.create');
    Route::post('/hop-dong/{contract}/gia-han', [UserContract::class, 'renew'])->name('contracts.renew');
    Route::post('/gia-han-hop-dong/{renewal}/dong-y', [UserContract::class, 'acceptRenewal'])->name('contracts.renewals.accept');
    Route::post('/gia-han-hop-dong/{renewal}/tu-choi', [UserContract::class, 'rejectRenewal'])->name('contracts.renewals.reject');
    Route::resource('hoa-don', UserInvoice::class)
        ->except(['show'])
        ->parameters(['hoa-don' => 'invoice'])
        ->names('invoices');
    Route::post('/hoa-don/{invoice}/da-thanh-toan', [UserInvoice::class, 'markPaid'])->name('invoices.mark-paid');


    //thtoong bÃ¡o
    Route::get('/', [UserNotification::class, 'index'])->name('notifications.index');
    Route::get('/doc/{id}', [UserNotification::class, 'read'])->name('notifications.read');
    Route::post('/doc-tat-ca', [UserNotification::class, 'readAll'])->name('notifications.readAll');

    //xÃ¡c nháº­n mua gÃ³i
    Route::get('/goi-dich-vu/xac-nhan/{id}', [UserMembership::class, 'confirm'])
        ->name('membership.confirm');
    Route::post('/goi-dich-vu/thanh-toan/{id}', [UserMembership::class, 'purchase'])
        ->name('membership.purchase');


});

Route::post('/webhooks/bank-transfer', BankTransferWebhookController::class)
    ->name('webhooks.bank-transfer');

Route::post('/chatbot/search', [ChatbotController::class, 'search'])->name('chatbot.search');


Route::middleware('auth')->group(function () {
    Route::post('/luu-tin/{id}', [UserSavePost::class, 'store'])->name('saved-post.store');

    Route::get('/tin-da-luu', [UserSavePost::class, 'index'])->name('saved-post.index');
    Route::post('/bai-viet/to-cao/{id}', [FrontendPostReport::class, 'store'])->name('post.report');
});


Route::name('frontend.')->group(function () {

    Route::get('/', [FrontendHome::class, 'index'])->name('home');
    Route::get('/moi-nhat', [FrontendHome::class, 'new_post'])->name('new_post');
    Route::get('/danh-muc/{slug}', [FrontendHome::class, 'category_show'])->name('category.show');

    Route::get('/bai-viet/chi-tiet/{id}-{slug}', [FrontendHome::class, 'show'])->name('post.show');

    //
    Route::get('/bai-viet-de-xuat/xem-tat-ca', [FrontendHome::class, 'allPost'])
        ->defaults('type', 'suggest')
        ->name('all-post.suggest');
    Route::get('/bai-viet-noi-bat/xem-tat-ca', [FrontendHome::class, 'allPost'])
        ->defaults('type', 'featured')
        ->name('all-post.featured');
    Route::get('/bai-viet-thuong/xem-tat-ca', [FrontendHome::class, 'allPost'])
        ->defaults('type', 'normal')
        ->name('all-post.normal');

    Route::get('provinces', [LocationController::class, 'provinces']);
    Route::get('districts/{province}', [LocationController::class, 'districts']);
    Route::get('wards/{district}', [LocationController::class, 'wards']);
    // Route::get('/xac-thuc', [UserHome::class, 'authLandlord'])->name('auth_landlord');
    Route::get('/lien-he', [FrontendContact::class, 'index'])->name('contact.index');
    Route::get('/tin-tuc', [FrontendNew::class, 'index'])->name('new.index');
    //
    Route::middleware('auth')->group(function () {
        Route::get('/ho-so', [UserHome::class, 'index'])->name('profile.index');
        Route::put('/ho-so/cap-nhat', [UserHome::class, 'updateProfile'])->name('profile.update');
        Route::post('/ho-so/gui-otp-doi-mat-khau', [UserHome::class, 'sendPasswordOtp'])->name('profile.password.otp');
        Route::put('/ho-so/doi-mat-khau', [UserHome::class, 'updatePassword'])->name('profile.password');
        Route::delete('/ho-so/xoa', [UserHome::class, 'destroy'])->name('profile.delete');
    });

});

Route::name('api.')->group(function () {
    Route::get('provinces', [LocationController::class, 'provinces']);
    Route::get('districts/{province}', [LocationController::class, 'districts']);
    Route::get('wards/{district}', [LocationController::class, 'wards']);
});


Route::name('verify.')->group(function () {

    Route::get('/xac-thuc', [VerifyController::class, 'create'])
        ->name('auth_landlord');
    Route::post('/xac-thuc-email', [VerifyController::class, 'verify'])->name('email');
    Route::post('/gui-otp', [VerifyController::class, 'sendOtp'])->name('send.otp');


});

// Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {

// });

