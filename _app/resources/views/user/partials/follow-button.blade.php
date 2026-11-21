<form method="POST" action="{{ route('user.shop.follow', $shop->user_name) }}" class="follow-form js-follow-form">
    @csrf
    <button type="submit" class="btn-follow {{ $following ? 'is-following' : '' }}" aria-pressed="{{ $following ? 'true' : 'false' }}">
        <i class="fa-solid fa-user-plus ico-follow" aria-hidden="true"></i>
        <i class="fa-solid fa-user-minus ico-unfollow" aria-hidden="true"></i>
        <span class="lbl-follow">ফলো করুন</span>
        <span class="lbl-unfollow">আনফলো করুন</span>
    </button>
</form>
