<?php
namespace App\Filament\Admin\Resources;
use App\Domain\Identity\Roles;
use App\Filament\Admin\Resources\ServiceRequestResource\Pages;
use App\Models\ServiceRequest;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class ServiceRequestResource extends Resource
{
    protected static ?string $model = ServiceRequest::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-inbox';
    protected static string | \UnitEnum | null $navigationGroup = 'Service operations';
    protected static ?int $navigationSort = 2;
    public static function canViewAny(): bool { return auth()->user()?->hasStaffAccess() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->can('create service requests') ?? false; }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->visibleTo(auth()->user()); }
    public static function form(Schema $schema): Schema { return $schema->components([Select::make('site_id')->relationship('site', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable()->required(), Select::make('asset_id')->relationship('asset', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), Select::make('service_type_id')->relationship('serviceType', 'name', fn (Builder $query) => $query->visibleTo(auth()->user()))->searchable(), Select::make('priority')->options(['emergency' => 'Emergency', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'])->default('normal')->required(), TextInput::make('subject')->required()->maxLength(255), Textarea::make('description')->required()->columnSpanFull()])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('request_number')->searchable()->sortable(), TextColumn::make('subject')->searchable(), TextColumn::make('site.name')->label('Outlet'), TextColumn::make('priority')->badge()->color(fn ($state) => match ($state) { 'emergency' => 'danger', 'high' => 'warning', default => 'gray' }), TextColumn::make('status')->badge(), TextColumn::make('created_at')->dateTime()->sortable()])->filters([SelectFilter::make('status')->options(['new' => 'New', 'converted' => 'Converted', 'closed' => 'Closed'])])->recordActions([ViewAction::make()])->defaultSort('created_at', 'desc'); }
    public static function infolist(Schema $schema): Schema { return $schema->components([\Filament\Infolists\Components\TextEntry::make('request_number'), \Filament\Infolists\Components\TextEntry::make('subject'), \Filament\Infolists\Components\TextEntry::make('client.name'), \Filament\Infolists\Components\TextEntry::make('site.name'), \Filament\Infolists\Components\TextEntry::make('asset.name'), \Filament\Infolists\Components\TextEntry::make('serviceType.name'), \Filament\Infolists\Components\TextEntry::make('priority'), \Filament\Infolists\Components\TextEntry::make('status'), \Filament\Infolists\Components\TextEntry::make('source_channel'), \Filament\Infolists\Components\TextEntry::make('created_at')->dateTime(), \Filament\Infolists\Components\TextEntry::make('description')->columnSpanFull()])->columns(2); }
    public static function getPages(): array { return ['index' => Pages\ListServiceRequests::route('/'), 'create' => Pages\CreateServiceRequest::route('/create'), 'view' => Pages\ViewServiceRequest::route('/{record}')]; }
}
