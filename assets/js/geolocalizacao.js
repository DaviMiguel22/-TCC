/**
 * Helper compartilhado do M.A.V.I. para solicitar permissão de localização
 * automaticamente e preencher cidade/UF, endereço e coordenadas.
 */
(function (global) {
    const UF_POR_ESTADO = {
        'Acre': 'AC', 'Alagoas': 'AL', 'Amapá': 'AP', 'Amazonas': 'AM',
        'Bahia': 'BA', 'Ceará': 'CE', 'Distrito Federal': 'DF', 'Espírito Santo': 'ES',
        'Goiás': 'GO', 'Maranhão': 'MA', 'Mato Grosso': 'MT', 'Mato Grosso do Sul': 'MS',
        'Minas Gerais': 'MG', 'Pará': 'PA', 'Paraíba': 'PB', 'Paraná': 'PR',
        'Pernambuco': 'PE', 'Piauí': 'PI', 'Rio de Janeiro': 'RJ', 'Rio Grande do Norte': 'RN',
        'Rio Grande do Sul': 'RS', 'Rondônia': 'RO', 'Roraima': 'RR', 'Santa Catarina': 'SC',
        'São Paulo': 'SP', 'Sergipe': 'SE', 'Tocantins': 'TO'
    };

    function formatarUF(addr) {
        if (!addr) return '';
        if (addr['ISO3166-2-lvl4'] && addr['ISO3166-2-lvl4'].startsWith('BR-')) {
            return addr['ISO3166-2-lvl4'].slice(3);
        }
        const estado = addr.state || '';
        return UF_POR_ESTADO[estado] || estado;
    }

    async function geocodificarReverso(lat, lng) {
        try {
            const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=pt-BR`;
            const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!resp.ok) return null;
            const data = await resp.json();
            const addr = data.address || {};

            const cidade = addr.city || addr.town || addr.municipality || addr.village || addr.county || '';
            const uf = formatarUF(addr);
            const cidadeUf = cidade && uf ? `${cidade} / ${uf}` : (cidade || uf || '');

            const logradouro = [addr.road, addr.house_number].filter(Boolean).join(', ');
            const bairro = addr.suburb || addr.neighbourhood || addr.city_district || '';
            const endereco = [logradouro, bairro].filter(Boolean).join(' - ');

            return { cidadeUf, endereco, raw: data };
        } catch (e) {
            return null;
        }
    }

    async function iniciarLocalizacaoAutomatica(opcoes) {
        const {
            bannerEl,
            statusEl,
            btnPermitirEl,
            btnRecusarEl,
            aoObterCoordenadas,
            aoObterEndereco,
            solicitarAoCarregar = true,
            sobrescreverCampos = false
        } = opcoes || {};

        function atualizarStatus(texto, tipo) {
            if (statusEl) {
                statusEl.textContent = texto;
                statusEl.dataset.geoState = tipo || '';
            }
        }

        function esconderBanner() {
            if (bannerEl) bannerEl.hidden = true;
        }

        async function capturar(manual) {
            if (!navigator.geolocation) {
                atualizarStatus('Seu navegador não oferece suporte à geolocalização automática. Preencha manualmente.', 'error');
                return;
            }

            atualizarStatus('📍 Solicitando permissão e obtendo sua localização...', 'loading');

            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    esconderBanner();
                    atualizarStatus(`📍 Localização obtida (${lat.toFixed(5)}, ${lng.toFixed(5)}).`, 'success');

                    if (typeof aoObterCoordenadas === 'function') {
                        aoObterCoordenadas(lat, lng, Boolean(manual));
                    }

                    if (typeof aoObterEndereco === 'function') {
                        const geo = await geocodificarReverso(lat, lng);
                        if (geo) {
                            aoObterEndereco(geo, Boolean(manual || sobrescreverCampos));
                        }
                    }
                },
                (err) => {
                    if (err && err.code === 1) {
                        atualizarStatus('Permissão de localização recusada. Você pode clicar em "Permitir localização" ou preencher manualmente.', 'denied');
                        if (bannerEl) bannerEl.hidden = false;
                    } else {
                        atualizarStatus('Não foi possível detectar sua localização agora. Tente novamente ou informe manualmente.', 'error');
                    }
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        }

        if (btnPermitirEl) {
            btnPermitirEl.addEventListener('click', () => capturar(true));
        }
        if (btnRecusarEl && bannerEl) {
            btnRecusarEl.addEventListener('click', () => {
                esconderBanner();
                atualizarStatus('Preenchimento manual selecionado. Você pode usar o GPS a qualquer momento.', 'idle');
            });
        }

        if (!navigator.geolocation) {
            atualizarStatus('Seu navegador não suporta geolocalização automática.', 'error');
            return { capturar };
        }

        let estadoPermissao = 'prompt';
        if (navigator.permissions && navigator.permissions.query) {
            try {
                const perm = await navigator.permissions.query({ name: 'geolocation' });
                estadoPermissao = perm.state;
            } catch (e) {}
        }

        if (estadoPermissao === 'granted') {
            esconderBanner();
            capturar(false);
        } else if (estadoPermissao === 'denied') {
            if (bannerEl) bannerEl.hidden = false;
            atualizarStatus('Localização bloqueada no navegador. Libere a permissão no cadeado da barra de endereço ou preencha manualmente.', 'denied');
        } else {
            if (bannerEl) bannerEl.hidden = false;
            if (solicitarAoCarregar) {
                capturar(false);
            }
        }

        return { capturar };
    }

    global.MaviGeo = {
        iniciarLocalizacaoAutomatica,
        geocodificarReverso
    };
})(window);
