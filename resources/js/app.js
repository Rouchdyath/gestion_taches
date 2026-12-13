

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const notifications = document.querySelector('#notifications');

if (notifications) {
	const refreshNotifications = async () => {
		try {
			const response = await fetch(notifications.dataset.notificationsUrl, {
				headers: { Accept: 'application/json' },
			});

			if (!response.ok) {
				throw new Error(`Impossible de charger les notifications (${response.status}).`);
			}

			const data = await response.json();
			notifications.classList.toggle('hidden', data.count === 0);

			if (data.count === 0) {
				return;
			}

			notifications.querySelector('h2').textContent =
				`${data.count} notification(s) non lue(s)`;

			const list = notifications.querySelector('ul');
			list.replaceChildren();

			data.notifications.forEach((notification) => {
				const item = document.createElement('li');
				const link = document.createElement('a');
				link.href = notification.url;
				link.textContent = notification.message;
				link.className = 'block rounded-lg bg-white p-2 leading-5 transition hover:bg-sky-100';
				link.addEventListener('click', async (event) => {
					event.preventDefault();

					try {
						const readResponse = await fetch(notification.read_url, {
							method: 'PATCH',
							headers: {
								Accept: 'application/json',
								'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
							},
						});

						if (!readResponse.ok) {
							throw new Error(`Impossible de marquer la notification comme lue (${readResponse.status}).`);
						}
					} catch (error) {
						console.error(error);
					}

					window.location.assign(notification.url);
				});
				item.append(link);
				list.append(item);
			});
		} catch (error) {
			console.error(error);
		}
	};

	refreshNotifications();
	window.setInterval(refreshNotifications, 30000);
}
