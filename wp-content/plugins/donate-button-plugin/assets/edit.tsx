import * as React from 'react';
import {Button} from "antd";
import {DonationDialog} from "./components/Dialogs/DonationDialog";

const Edit = () => {
	return (
		<Button
			type="default"
			style={{ borderColor: "#008dd2", borderWidth: "2px", borderRadius: "30px", color: "#008dd2" }}
			onClick={() => {
				DonationDialog.render();
			}}
		>
			Пожертвовать
		</Button>
	);
}
export default Edit;

