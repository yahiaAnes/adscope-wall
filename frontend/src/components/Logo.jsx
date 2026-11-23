import { Link } from 'react-router-dom';

export default function Logo({ to = '/' }) {
  return <Link to={to} className="logo" style={{ textDecoration: 'none' }}>Ad<b>Scope</b> Wall</Link>;
}
