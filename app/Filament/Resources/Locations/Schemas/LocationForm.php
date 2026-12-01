<?php

namespace App\Filament\Resources\Locations\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Tên khu trọ')
                    ->required()
                    ->maxLength(255),

                TextInput::make('address')
                    ->label('Địa chỉ')
                    ->maxLength(255),

                Select::make('user_id')
                    ->label('Chủ khu trọ')
                    ->relationship('user', 'name')
                    ->default(fn() => auth()->id())
                    ->searchable()
                    ->preload()
                    ->required(),

                Textarea::make('description')
                    ->label('Mô tả')
                    ->columnSpanFull(),

                Section::make('Thông tin nhận thanh toán')
                    ->description('Hiển thị trên hóa đơn và dùng để tạo mã QR chuyển khoản.')
                    ->schema([
                        Select::make('bank_bin')
                            ->label('Ngân hàng')
                            ->options(config('vietqr.banks'))
                            ->searchable()
                            ->placeholder('Chọn ngân hàng')
                            ->required(fn(Get $get) => filled($get('bank_account_number'))),

                        TextInput::make('bank_account_number')
                            ->label('Số tài khoản')
                            ->maxLength(30)
                            ->regex('/^[0-9]{6,19}$/')
                            ->live(onBlur: true)
                            ->required(fn(Get $get) => filled($get('bank_bin')))
                            ->validationMessages([
                                'regex' => 'Số tài khoản chỉ gồm 6 đến 19 chữ số, không có dấu cách.',
                            ]),

                        TextInput::make('bank_account_name')
                            ->label('Tên chủ tài khoản')
                            ->maxLength(100)
                            ->helperText('Đúng như ngân hàng đăng ký, không dấu. Hệ thống tự viết hoa.')
                            ->dehydrateStateUsing(fn($state) => filled($state) ? strtoupper(Str::ascii($state)) : null)
                            ->required(fn(Get $get) => filled($get('bank_account_number'))),

                        TextInput::make('contact_phone')
                            ->label('Số điện thoại liên hệ')
                            ->tel()
                            ->maxLength(20),

                        Textarea::make('invoice_note')
                            ->label('Ghi chú cuối hóa đơn')
                            ->placeholder('Ví dụ: Vui lòng thanh toán trước ngày 05 hằng tháng.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
