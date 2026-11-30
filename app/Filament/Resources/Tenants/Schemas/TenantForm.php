<?php

namespace App\Filament\Resources\Tenants\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use App\Models\Tenant;
use Filament\Forms\Components\FileUpload;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('full_name')
                    ->label('Họ và tên')
                    ->required()
                    ->maxLength(255),

                TextInput::make('phone')
                    ->label('Số điện thoại')
                    ->tel()
                    ->required()
                    ->regex('/^0[0-9]{9}$/')
                    ->validationMessages([
                        'regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
                    ]),

                TextInput::make('identity_number')
                    ->label('Số CCCD/CMND')
                    ->required()
                    ->regex('/^([0-9]{9}|[0-9]{12})$/')
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'regex' => 'CCCD gồm 12 chữ số, CMND gồm 9 chữ số.',
                        'unique' => 'Số CCCD/CMND này đã tồn tại trong hệ thống.',
                    ]),

                DatePicker::make('date_of_birth')
                    ->label('Ngày sinh')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->maxDate(now()),

                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),

                TextInput::make('address')
                    ->label('Địa chỉ thường trú')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                FileUpload::make('photos')
                    ->label('Ảnh người thuê (tối đa ' . Tenant::MAX_PHOTOS . ' ảnh)')
                    ->image()
                    ->multiple()
                    ->maxFiles(Tenant::MAX_PHOTOS)
                    ->maxSize(5120)
                    ->disk(Tenant::PHOTO_DISK)
                    ->directory('tenants')
                    ->visibility('private')
                    ->reorderable()
                    ->appendFiles()
                    ->panelLayout('grid')
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('1600')
                    ->imageResizeTargetHeight('1600')
                    ->openable()
                    ->downloadable()
                    ->helperText('Ví dụ: mặt trước CCCD, mặt sau CCCD, ảnh chân dung. Ảnh được lưu riêng tư, chỉ người đăng nhập mới xem được.')
                    ->validationMessages([
                        'max' => 'Chỉ được tải tối đa ' . Tenant::MAX_PHOTOS . ' ảnh.',
                    ])
                    ->columnSpanFull(),

                Textarea::make('note')
                    ->label('Ghi chú')
                    ->columnSpanFull(),
            ]);
    }
}
