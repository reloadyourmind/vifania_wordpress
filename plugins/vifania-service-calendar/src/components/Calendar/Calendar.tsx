import { Row, Col, Segmented, Button, Space, Typography } from 'antd';
import { LeftOutlined, RightOutlined } from '@ant-design/icons';
import { DayDefinition, EventDefinition } from './CalendarTypes';
import { DayOfWeek } from './DayOfWeek';
import * as React from 'react';
import styled from 'styled-components';
import axios from 'axios';
import moment from 'moment';
import 'moment/locale/ru';

moment.locale( 'ru' );

const DAY_NAMES = [
	'Понедельник',
	'Вторник',
	'Среда',
	'Четверг',
	'Пятница',
	'Суббота',
	'Воскресенье',
];

type CalendarEvent = {
	id: string;
	name: string;
	event_date: string;
	event_time: string;
	background_color?: string;
	link?: string;
};

type ViewMode = 'day' | 'week' | 'month';

const getWeekdayIndex = (dateString: string): number => {
	const day = new Date(`${dateString}T12:00:00`).getDay();
	return day === 0 ? 6 : day - 1;
};

const dedupeByWeekdayAndTitle = (events: CalendarEvent[]): CalendarEvent[] => {
	const seen = new Map<string, CalendarEvent>();

	events.forEach((event) => {
		if (!event.event_date) {
			return;
		}

		const weekday = getWeekdayIndex(event.event_date);
		const key = `${weekday}:${event.name}`;

		if (!seen.has(key)) {
			seen.set(key, event);
		}
	});

	return Array.from(seen.values());
};

const transformEventsToDays = (
	events: CalendarEvent[],
	baseDate: moment.Moment,
 	mode: ViewMode
): DayDefinition[] => {
 	const filtered = events.filter((e) => !!e.event_date);

 	if (mode === 'day') {
 		const dayStr = baseDate.format('YYYY-MM-DD');
 		const dayEvents = filtered.filter((ev) => ev.event_date === dayStr);

 		return [
 			{
 				name: baseDate.format('dddd'),
 				number: baseDate.format('D'),
 				events: dayEvents.map((event): EventDefinition => ({
 					name: event.name,
 					link: event.link || '',
 					time: event.event_time || '',
 					backgroundColor: event.background_color || '#E2E9EE',
 				})),
 			},
 		];
 	}

 	if (mode === 'week') {
 		const startOfWeek = baseDate.clone().startOf('isoWeek');

 		return DAY_NAMES.map((dayName, index) => {
 			const dayMoment = startOfWeek.clone().add(index, 'days');
 			const dayEvents = filtered.filter(
 				(event) => event.event_date === dayMoment.format('YYYY-MM-DD')
 			);

 			return {
 				name: dayName,
 				number: dayMoment.format('D'),
 				events: dayEvents.map((event): EventDefinition => ({
 					name: event.name,
 					link: event.link || '',
 					time: event.event_time || '',
 					backgroundColor: event.background_color || '#E2E9EE',
 				})),
 			};
 		});
 	}

 	// month
 	const startOfMonth = baseDate.clone().startOf('month');
 	const daysInMonth = baseDate.daysInMonth();
 	const days: DayDefinition[] = [];

 	for (let i = 0; i < daysInMonth; i++) {
 		const d = startOfMonth.clone().add(i, 'days');
 		const dayEvents = filtered.filter((event) => event.event_date === d.format('YYYY-MM-DD'));

 		days.push({
 			name: d.format('dddd'),
 			number: d.format('D'),
 			events: dayEvents.map((event): EventDefinition => ({
 				name: event.name,
 				link: event.link || '',
 				time: event.event_time || '',
 				backgroundColor: event.background_color || '#E2E9EE',
 			})),
 		});
 	}

 	return days;
};

export const Calendar = () => {
 	const [events, setEvents] = React.useState<CalendarEvent[]>([]);
 	const [viewMode, setViewMode] = React.useState<ViewMode>('week');
 	const [currentDate, setCurrentDate] = React.useState<moment.Moment>(moment());

 	React.useEffect(() => {
 		const fetchEvents = async () => {
 			try {
 				const response = await axios.get<CalendarEvent[]>(
 					'/wp-json/vifania/v1/service-calendar/events'
 				);

 				setEvents(response.data || []);
 			} catch (error) {
 				console.error('Error fetching calendar events:', error);
 			}
 		};

 		fetchEvents();
 	}, []);

 	const days = React.useMemo(
 		() => transformEventsToDays(events, currentDate, viewMode),
 		[events, currentDate, viewMode]
 	);

 	const onPrev = () => {
 		if (viewMode === 'day') setCurrentDate((d) => d.clone().subtract(1, 'day'));
 		else if (viewMode === 'week') setCurrentDate((d) => d.clone().subtract(1, 'week'));
 		else setCurrentDate((d) => d.clone().subtract(1, 'month'));
 	};

 	const onNext = () => {
 		if (viewMode === 'day') setCurrentDate((d) => d.clone().add(1, 'day'));
 		else if (viewMode === 'week') setCurrentDate((d) => d.clone().add(1, 'week'));
 		else setCurrentDate((d) => d.clone().add(1, 'month'));
 	};

 	const onToday = () => setCurrentDate(moment());

 	const title =
 		viewMode === 'month'
 			? currentDate.format('MMMM YYYY')
 			: viewMode === 'week'
 			? currentDate.clone().startOf('isoWeek').format('D MMM') + ' — ' + currentDate.clone().endOf('isoWeek').format('D MMM')
 			: currentDate.format('D MMMM YYYY');

	const monthGridItems = React.useMemo(() => {
		const startOfMonth = currentDate.clone().startOf('month');
		const offset = startOfMonth.isoWeekday() - 1;
		const blanks = Array.from({ length: offset }, () => null as DayDefinition | null);
		return [...blanks, ...days];
	}, [currentDate, days]);

	return (
		<StyledWrapper>
			<div style={{ padding: 12, display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 12 }}>
				<Space wrap>
					<Typography.Title level={4} style={{ margin: 0 }}>{title}</Typography.Title>
					<Segmented
						options={[{ label: 'День', value: 'day' }, { label: 'Неделя', value: 'week' }, { label: 'Месяц', value: 'month' }]}
						value={viewMode}
						onChange={(val) => setViewMode(val as ViewMode)}
					/>
				</Space>

				<Space wrap>
					<Button icon={<LeftOutlined />} onClick={onPrev} />
					<Button onClick={onToday}>Сегодня</Button>
					<Button icon={<RightOutlined />} onClick={onNext} />
				</Space>
			</div>

			{viewMode === 'month' ? (
				<MonthGrid>
					{monthGridItems.map((day, idx) =>
						day ? (
							<DayOfWeek key={`${day.name}-${day.number}-${idx}`} {...day} />
						) : (
							<EmptyDay key={`empty-${idx}`} />
						)
					)}
				</MonthGrid>
			) : (
				<Row gutter={[12, 12]}>
					{days.map((day) => (
						<Col xs={24} sm={12} md={8} lg={6} xl={4} key={`${day.name}-${day.number}`}>
							<DayOfWeek {...day} />
						</Col>
					))}
				</Row>
			)}
		</StyledWrapper>
	);
};

const StyledWrapper = styled.div`
	background-color: #ffffff;
	border-radius: 25px;
	overflow: hidden;
`;

const MonthGrid = styled.div`
	display: grid;
	grid-template-columns: repeat(7, minmax(0, 1fr));
	gap: 12px;
	padding: 0 12px 12px;

	@media (max-width: 900px) {
		grid-template-columns: repeat(2, minmax(0, 1fr));
	}

	@media (max-width: 600px) {
		grid-template-columns: 1fr;
	}
`;

const EmptyDay = styled.div`
	min-height: 160px;
	border-radius: 20px;
	background: transparent;
`;
