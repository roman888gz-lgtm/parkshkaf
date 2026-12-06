(function () {
  // Если статический JSON-LD уже вставлен в HTML — не дублируем граф.
  if (document.querySelector('script[data-org-ld]')) return;
  const siteUrl = 'https://parkshkaf.ru';
  const organization = {
    '@context': 'https://schema.org',
    '@type': ['Organization', 'LocalBusiness'],
    '@id': siteUrl + '/#organization',
    name: 'ПАРКШКАФ',
    url: siteUrl + '/',
    logo: siteUrl + '/favicon.svg',
    image: siteUrl + '/assets/shkaf-parking.jpg',
    description: 'Производство и монтаж ролетных шкафов и металлических стеллажей для машиномест в паркингах Москвы и Московской области.',
    email: 'master@parkshkaf.ru',
    telephone: '+74999645669',
    priceRange: '₽₽',
    address: {
      '@type': 'PostalAddress',
      streetAddress: 'ул. Стрелковая, д. 17',
      addressLocality: 'Мытищи',
      addressRegion: 'Московская область',
      postalCode: '141013',
      addressCountry: 'RU'
    },
    areaServed: [
      { '@type': 'City', name: 'Москва' },
      { '@type': 'AdministrativeArea', name: 'Московская область' }
    ],
    openingHoursSpecification: [
      {
        '@type': 'OpeningHoursSpecification',
        dayOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
        opens: '09:00',
        closes: '19:00'
      },
      {
        '@type': 'OpeningHoursSpecification',
        dayOfWeek: 'Saturday',
        opens: '10:00',
        closes: '16:00'
      }
    ]
  };

  const website = {
    '@context': 'https://schema.org',
    '@type': 'WebSite',
    '@id': siteUrl + '/#website',
    url: siteUrl + '/',
    name: 'ПАРКШКАФ',
    publisher: { '@id': siteUrl + '/#organization' },
    inLanguage: 'ru-RU'
  };

  const schema = document.createElement('script');
  schema.type = 'application/ld+json';
  schema.textContent = JSON.stringify({ '@context': 'https://schema.org', '@graph': [organization, website] });
  document.head.appendChild(schema);
}());
