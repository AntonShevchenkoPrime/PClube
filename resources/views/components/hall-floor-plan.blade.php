                    <div class="hall-plan hall-plan-{{ $type }}" aria-label="Интерактивная схема {{ $name }}">
                        <div class="hall-windows"><span>Окна</span><i aria-hidden="true"></i></div>
                        <div class="hall-floor">
                            <div class="hall-stations" style="--hall-columns: {{ $room[$type === 'vip' ? 'vip_columns' : 'columns'] }}" aria-label="Игровые места">
                                @forelse ($states as $seat => $state)
                                    @if ($staticPreview ?? false)
                                        <span class="hall-seat hall-{{ $state }}" aria-hidden="true"><strong>{{ sprintf('%02d', $seat) }}</strong></span>
                                    @else
                                    <a class="hall-seat hall-{{ $state }} {{ $selected === $seat && $state === 'free' ? 'hall-selected' : '' }}"
                                        href="{{ route($planRoute, $query + ($context ?? []) + ['seat' => $seat]) }}#seat-details"
                                        aria-label="{{ \App\Services\HallLayout::code($platform, $seat) }} · {{ $stateLabels[$state] }}"
                                        @if ($selected === $seat) aria-current="true" @endif>
                                        <x-club-icon :name="$room['icon']" />
                                        <strong>{{ sprintf('%02d', $seat) }}</strong>
                                        <small>{{ $platform }}</small>
                                    </a>
                                    @endif
                                @empty
                                    <p class="club-muted">Места этого типа пока не заведены.</p>
                                @endforelse
                            </div>
                            <div class="hall-lounge">
                                <strong>{{ $type === 'vip' ? 'VIP-лаунж' : 'Лаунж' }}</strong>
                                <div class="hall-sofa" aria-label="Диван"><span></span><span></span></div>
                                <small>Диваны</small>
                                <div class="hall-sofa" aria-hidden="true"><span></span><span></span></div>
                                <div class="hall-reception">Ресепшен</div>
                            </div>
                        </div>
                        <div class="hall-corridor"><span class="hall-door">Вход / выход</span><span>Общий проход</span></div>
                    </div>
