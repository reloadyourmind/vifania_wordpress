import { Typography } from 'antd';
import { observer } from 'mobx-react-lite';
import * as React from 'react';
import styled from 'styled-components';

type EventCardProps = {
	name: string;
	time: string;
	backgroundColor?: string;
	link: string;
};

export const EventCard = observer(
	({ name, time, backgroundColor, link }: EventCardProps) => {
		const content = (
			<>
				<Time>{time}</Time>
				<Name>{name}</Name>
			</>
		);

		if (link) {
			return (
				<CardLink
					href={link}
					backgroundColor={backgroundColor}
					aria-label={name}
				>
					{content}
				</CardLink>
			);
		}

		return <Card backgroundColor={backgroundColor}>{content}</Card>;
	}
);

const cardStyles = `
	display: flex;
	flex-direction: column;
	margin: 10px 10px 0;
	padding: 10px;
	border-radius: 15px;
	text-decoration: none;
	color: inherit;
	transition: opacity 0.2s ease;

	&:hover {
		opacity: 0.85;
	}
`;

const Card = styled.div<{ backgroundColor?: string }>`
	${cardStyles}
	background-color: ${(props) => props?.backgroundColor || '#5856D619'};
`;

const CardLink = styled.a<{ backgroundColor?: string }>`
	${cardStyles}
	background-color: ${(props) => props?.backgroundColor || '#5856D619'};
`;

const Time = styled(Typography.Text)`
	font-weight: 600;
	font-size: 20px;
	line-height: 25px;
	color: #000000;
`;

const Name = styled(Typography.Text)`
	font-weight: 400;
	font-size: 16px;
	line-height: 19px;
	color: #000000;
`;
