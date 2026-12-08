<x-ui.dialog.content class="max-h- w-full overflow-hidden p-0 sm:max-w-2xl">
    <x-ui.scroll-area class="max-h-" viewport-class="max-h-">
        <div class="p-6 sm:p-8">
            <x-ui.dialog.header class="gap-1 sm:gap-2">
                <x-ui.dialog.title class="text-xl font-semibold text-gray-800 sm:text-2xl dark:text-white/90">
                    Edit Admin Profile
                </x-ui.dialog.title>
                <x-ui.dialog.description class="text-sm text-gray-500 dark:text-gray-400">
                    Update name, phone or reset password. Leave password blank to keep current password.
                </x-ui.dialog.description>
            </x-ui.dialog.header>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="mt-4 space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Name <span class="text-red-500">*</span></label>
                        <x-ui.input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" placeholder="Enter name" required />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">Email Address <span class="text-red-500">*</span></label>
                            <x-ui.input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" placeholder="info@example.com" required />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">Phone <span class="text-red-500">*</span></label>
                            <x-ui.input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="+91 98765 43210" required />
                        </div>
                    </div>
                </div>

                <div class="space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Reset Password</h3>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium">Current Password</label>
                        <x-ui.input type="password" name="current_password" placeholder="Enter current password" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">New Password</label>
                            <x-ui.input type="password" name="password" placeholder="Leave blank to keep old password" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium">Confirm New Password</label>
                            <x-ui.input type="password" name="password_confirmation" placeholder="Repeat new password" />
                        </div>
                    </div>
                    @error('current_password')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
                    @error('password')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 pt-3 sm:flex-row">
                    <x-ui.button type="button" variant="outline" @click="close()">Close</x-ui.button>
                    <x-ui.button type="submit">Save Changes</x-ui.button>
                </div>
            </form>
        </div>
    </x-ui.scroll-area>
</x-ui.dialog.content>