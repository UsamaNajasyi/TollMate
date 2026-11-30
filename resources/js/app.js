const tripForm = document.querySelector('[data-route-map]');

if (tripForm) {
    const originSelect = tripForm.querySelector('#origin');
    const destinationSelect = tripForm.querySelector('#destination');
    const vehicleSelect = tripForm.querySelector('#vehicle');
    const submitButton = tripForm.querySelector('.calculate-button');
    const availabilityMessage = document.querySelector('[data-route-availability]');
    const routeMap = JSON.parse(tripForm.dataset.routeMap || '{}');
    const classIds = Object.keys(routeMap);
    const originSearch = document.querySelector('[data-location-search="origin"]');
    const destinationSearch = document.querySelector('[data-location-search="destination"]');

    const destinationIds = (vehicleId, originId) => {
        if (vehicleId) {
            return routeMap[vehicleId]?.[originId] || [];
        }

        return [...new Set(classIds.flatMap((classId) => routeMap[classId]?.[originId] || []))];
    };

    const originIds = (vehicleId) => {
        if (vehicleId) {
            return Object.keys(routeMap[vehicleId] || {}).filter((id) => routeMap[vehicleId][id]?.length);
        }

        return [...new Set(classIds.flatMap((classId) => Object.keys(routeMap[classId] || {}).filter((id) => routeMap[classId][id]?.length)))];
    };

    const searchableText = (option) => (option.dataset.search || option.textContent || '').toLocaleLowerCase('id-ID');

    const hideEmptyGroups = (select) => {
        [...select.querySelectorAll('optgroup')].forEach((group) => {
            const hasVisibleOption = [...group.querySelectorAll('option')].some((option) => !option.hidden);
            group.hidden = !hasVisibleOption;
        });
    };

    const applyVisibility = (select, availableIds, query) => {
        const normalizedQuery = query.trim().toLocaleLowerCase('id-ID');

        [...select.options].forEach((option) => {
            if (option.value === '') {
                option.hidden = false;

                return;
            }

            const isAvailable = availableIds.includes(option.value);
            const matchesQuery = normalizedQuery === '' || searchableText(option).includes(normalizedQuery);
            option.hidden = !(isAvailable && (matchesQuery || option.selected));
        });

        hideEmptyGroups(select);
    };

    const updateAvailability = () => {
        const vehicleId = vehicleSelect.value;
        const availableOrigins = originIds(vehicleId);

        applyVisibility(originSelect, availableOrigins, originSearch?.value || '');

        if (originSelect.value && !availableOrigins.includes(originSelect.value)) {
            originSelect.value = '';
        }

        const activeOriginId = originSelect.value;
        const availableDestinations = activeOriginId ? destinationIds(vehicleId, activeOriginId).map(String) : [];

        applyVisibility(destinationSelect, availableDestinations, destinationSearch?.value || '');

        if (destinationSelect.value && !availableDestinations.includes(destinationSelect.value)) {
            destinationSelect.value = '';
        }

        const isRouteAvailable = activeOriginId
            && destinationSelect.value
            && availableDestinations.includes(destinationSelect.value);
        submitButton.disabled = !isRouteAvailable;

        if (!activeOriginId) {
            availabilityMessage.textContent = 'Pilih gerbang asal yang memiliki tarif aktif.';
        } else if (!vehicleId) {
            availabilityMessage.textContent = 'Pilih golongan kendaraan untuk menampilkan gerbang tujuan yang bisa dihitung.';
        } else if (availableDestinations.length === 0) {
            availabilityMessage.textContent = 'Belum ada tujuan bertarif aktif dari gerbang ini.';
        } else if (isRouteAvailable) {
            availabilityMessage.textContent = 'Rute tersedia. Tarif setiap gerbang akan ditampilkan setelah kamu mencari.';
        } else {
            availabilityMessage.textContent = `${availableDestinations.length} gerbang tujuan bertarif tersedia dari titik ini.`;
        }
    };

    [originSelect, destinationSelect, vehicleSelect].forEach((select) => {
        select.addEventListener('change', () => {
            document.querySelector('.form-alert')?.remove();
            updateAvailability();
        });
    });

    [originSearch, destinationSearch].forEach((input) => {
        input?.addEventListener('input', updateAvailability);
    });

    document.querySelector('[data-route-swap]')?.addEventListener('click', () => {
        [originSelect.value, destinationSelect.value] = [destinationSelect.value, originSelect.value];
        if (originSearch && destinationSearch) {
            [originSearch.value, destinationSearch.value] = [destinationSearch.value, originSearch.value];
        }
        updateAvailability();
    });

    updateAvailability();
}

document.querySelectorAll('[data-option-filter]').forEach((input) => {
    const select = document.getElementById(input.dataset.optionFilter);

    if (!select) {
        return;
    }

    input.addEventListener('input', () => {
        const query = input.value.trim().toLocaleLowerCase('id-ID');

        [...select.options].forEach((option) => {
            if (option.value === '') {
                return;
            }

            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase('id-ID').includes(query);
        });
    });
});
